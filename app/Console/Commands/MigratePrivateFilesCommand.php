<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\FuelDocument;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MigratePrivateFilesCommand extends Command
{
    protected $signature = 'files:migrate-private
        {--dry-run : Report changes without copying, updating, or deleting files}
        {--category= : Limit to documents, maintenance, or fuel}';

    protected $description = 'Move sensitive files from public storage to verified private storage';

    /** @var array<string, int> */
    private array $counts = [
        'migrated' => 0,
        'skipped' => 0,
        'missing' => 0,
        'failed' => 0,
        'orphans' => 0,
    ];

    /** @var array<int, string> */
    private array $orphanPaths = [];

    public function handle(): int
    {
        $category = strtolower(trim((string) $this->option('category')));
        $allowed = ['', 'documents', 'maintenance', 'fuel'];

        if (! in_array($category, $allowed, true)) {
            $this->error('Invalid category. Use documents, maintenance, or fuel.');

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');
        $this->info($dryRun ? 'DRY RUN: no files or records will be changed.' : 'Migrating sensitive files.');

        if ($category === '' || $category === 'documents' || $category === 'maintenance') {
            Document::query()->orderBy('document_id')->each(function (Document $document) use ($category, $dryRun): void {
                $recordCategory = $this->documentCategory($document);

                if ($category !== '' && $category !== $recordCategory) {
                    return;
                }

                $targetDirectory = $recordCategory === 'maintenance'
                    ? 'maintenance-documents'
                    : 'documents';

                $this->migrateRecord($document, $targetDirectory, $dryRun);
            });
        }

        if ($category === '' || $category === 'fuel') {
            FuelDocument::query()->orderBy('fuel_document_id')->each(
                fn (FuelDocument $document) => $this->migrateRecord($document, 'fuel-documents', $dryRun)
            );
        }

        $this->reportPublicOrphans($category);

        $this->newLine();
        $this->table(
            ['Result', 'Count'],
            collect($this->counts)->map(fn (int $count, string $label) => [$label, $count])->values()->all()
        );

        if ($this->orphanPaths !== []) {
            $this->warn('Public files with no matching database record were left untouched:');
            foreach (array_slice($this->orphanPaths, 0, 20) as $path) {
                $this->line("  - {$path}");
            }

            if (count($this->orphanPaths) > 20) {
                $this->line('  ...and '.(count($this->orphanPaths) - 20).' more.');
            }
        }

        return $this->counts['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function documentCategory(Document $document): string
    {
        return $document->maintenance_id !== null
            || in_array($document->document_type, ['request_form', 'approved_receipt'], true)
                ? 'maintenance'
                : 'documents';
    }

    private function migrateRecord(Model $record, string $targetDirectory, bool $dryRun): void
    {
        $key = $record->getTable().'.'.$record->getKey();
        $currentPath = $this->normalizeStoredPath((string) $record->getAttribute('file_path'));

        if ($currentPath === '' || basename($currentPath) === '') {
            $this->counts['failed']++;
            $this->error("FAILED {$key}: invalid stored path.");

            return;
        }

        $local = Storage::disk('local');
        $public = Storage::disk('public');
        $targetPath = trim($targetDirectory, '/').'/'.basename($currentPath);

        $sourceDiskName = null;
        if ($local->exists($currentPath)) {
            $sourceDiskName = 'local';
        } elseif ($public->exists($currentPath)) {
            $sourceDiskName = 'public';
        }

        if ($sourceDiskName === null) {
            $this->counts['missing']++;
            $this->warn("MISSING {$key}: {$currentPath}");

            return;
        }

        $source = Storage::disk($sourceDiskName);
        $publicDuplicate = $public->exists($currentPath);

        if ($sourceDiskName === 'local' && $currentPath === $targetPath) {
            if (! $publicDuplicate) {
                $this->counts['skipped']++;
                $this->line("SKIPPED {$key}: already private at {$targetPath}");

                return;
            }

            if (! $this->filesMatch($local, $targetPath, $public, $currentPath)) {
                $this->counts['failed']++;
                $this->error("FAILED {$key}: private and public copies differ at {$currentPath}");

                return;
            }

            $this->counts['migrated']++;
            $this->line(($dryRun ? 'WOULD REMOVE PUBLIC COPY ' : 'REMOVED PUBLIC COPY ')."{$key}: {$currentPath}");

            if (! $dryRun && ! $public->delete($currentPath)) {
                $this->counts['migrated']--;
                $this->counts['failed']++;
                $this->error("FAILED {$key}: verified public duplicate could not be removed.");
            }

            return;
        }

        $targetPath = $this->availableTargetPath($record, $source, $currentPath, $targetPath);

        if ($dryRun) {
            $this->counts['migrated']++;
            $this->line("WOULD MIGRATE {$key}: {$sourceDiskName}:{$currentPath} -> local:{$targetPath}");

            return;
        }

        try {
            $stream = $source->readStream($currentPath);
            if ($stream === false) {
                throw new \RuntimeException('Source file could not be opened.');
            }

            try {
                if (! $local->put($targetPath, $stream)) {
                    throw new \RuntimeException('Private copy could not be written.');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if (! $this->filesMatch($source, $currentPath, $local, $targetPath)) {
                throw new \RuntimeException('Copied file failed size/hash verification.');
            }

            DB::transaction(function () use ($record, $targetPath): void {
                $record->setAttribute('file_path', $targetPath);
                $record->saveOrFail();
            });

            if (! $source->delete($currentPath)) {
                throw new \RuntimeException('Database was updated, but the verified source copy could not be removed.');
            }

            $this->counts['migrated']++;
            $this->info("MIGRATED {$key}: {$sourceDiskName}:{$currentPath} -> local:{$targetPath}");
        } catch (Throwable $exception) {
            $this->counts['failed']++;
            $this->error("FAILED {$key}: {$exception->getMessage()}");
        }
    }

    private function availableTargetPath(Model $record, $source, string $sourcePath, string $targetPath): string
    {
        $local = Storage::disk('local');

        if (! $local->exists($targetPath) || $this->filesMatch($source, $sourcePath, $local, $targetPath)) {
            return $targetPath;
        }

        $extension = pathinfo($targetPath, PATHINFO_EXTENSION);
        $name = pathinfo($targetPath, PATHINFO_FILENAME);
        $suffix = $extension === '' ? '' : '.'.$extension;
        $candidate = dirname($targetPath).'/'.$name.'-'.$record->getKey().$suffix;

        if (! $local->exists($candidate) || $this->filesMatch($source, $sourcePath, $local, $candidate)) {
            return $candidate;
        }

        return dirname($targetPath).'/'.$name.'-'.substr($this->fileHash($source, $sourcePath), 0, 12).$suffix;
    }

    private function filesMatch($leftDisk, string $leftPath, $rightDisk, string $rightPath): bool
    {
        return $leftDisk->exists($leftPath)
            && $rightDisk->exists($rightPath)
            && $leftDisk->size($leftPath) === $rightDisk->size($rightPath)
            && hash_equals($this->fileHash($leftDisk, $leftPath), $this->fileHash($rightDisk, $rightPath));
    }

    private function fileHash($disk, string $path): string
    {
        $hash = hash_file('sha256', $disk->path($path));

        if ($hash === false) {
            throw new \RuntimeException("Could not hash {$path}.");
        }

        return $hash;
    }

    private function normalizeStoredPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $urlPath = parse_url($path, PHP_URL_PATH);
        if (is_string($urlPath) && $urlPath !== '') {
            $path = rawurldecode($urlPath);
        }

        $path = ltrim($path, '/');
        foreach ([
            'storage/app/public/',
            'storage/app/private/',
            'app/public/',
            'app/private/',
            'storage/',
            'public/',
            'private/',
        ] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        return ltrim($path, '/');
    }

    private function reportPublicOrphans(string $category): void
    {
        $directories = match ($category) {
            'documents' => ['documents'],
            'maintenance' => ['maintenance_docs', 'maintenance_reports'],
            'fuel' => ['fuel-documents', 'fuel_docs'],
            default => ['documents', 'maintenance_docs', 'maintenance_reports', 'fuel-documents', 'fuel_docs'],
        };

        $referenced = Document::query()->pluck('file_path')
            ->merge(FuelDocument::query()->pluck('file_path'))
            ->map(fn ($path) => $this->normalizeStoredPath((string) $path))
            ->filter()
            ->flip();

        $public = Storage::disk('public');
        foreach ($directories as $directory) {
            foreach ($public->allFiles($directory) as $path) {
                if (! $referenced->has($path)) {
                    $this->orphanPaths[] = $path;
                }
            }
        }

        $this->counts['orphans'] = count($this->orphanPaths);
    }
}
