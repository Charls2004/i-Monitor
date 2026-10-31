<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\FuelDocument;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use SplFileInfo;

class CleanupOcrFilesCommand extends Command
{
    protected $signature = 'ocr:cleanup
        {--days= : Delete temporary OCR files older than this many days}
        {--dry-run : Report eligible files without deleting them}';

    protected $description = 'Delete unreferenced temporary OCR files after their retention period';

    public function handle(Filesystem $files): int
    {
        $days = $this->option('days');
        $days = $days === null ? (int) config('ocr.cleanup_days', 7) : (int) $days;

        if ($days < 1) {
            $this->error('The retention period must be at least one day.');

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');
        $cutoff = Carbon::now()->subDays($days)->getTimestamp();
        $roots = [
            storage_path('app/ocr/uploads'),
            storage_path('app/ocr/processed'),
        ];
        $referenced = $this->referencedPaths();
        $counts = ['eligible' => 0, 'deleted' => 0, 'referenced' => 0, 'recent' => 0, 'failed' => 0];

        $this->info(($dryRun ? 'DRY RUN: ' : '')."OCR retention is {$days} day(s).");

        foreach ($roots as $root) {
            if (! $files->isDirectory($root)) {
                $this->line("SKIPPED missing directory: {$root}");

                continue;
            }

            /** @var SplFileInfo $file */
            foreach ($files->allFiles($root) as $file) {
                $absolute = str_replace('\\', '/', $file->getPathname());
                $relative = ltrim(str_replace(str_replace('\\', '/', storage_path('app')).'/', '', $absolute), '/');

                if (isset($referenced[$relative]) || isset($referenced['ocr/'.$file->getFilename()])) {
                    $counts['referenced']++;
                    $this->line("REFERENCED {$relative}");

                    continue;
                }

                if ($file->getMTime() >= $cutoff) {
                    $counts['recent']++;

                    continue;
                }

                $counts['eligible']++;
                if ($dryRun) {
                    $this->line("WOULD DELETE {$relative}");

                    continue;
                }

                if ($files->delete($file->getPathname())) {
                    $counts['deleted']++;
                    $this->info("DELETED {$relative}");
                } else {
                    $counts['failed']++;
                    $this->error("FAILED {$relative}");
                }
            }
        }

        $this->table(
            ['Result', 'Count'],
            collect($counts)->map(fn (int $count, string $label) => [$label, $count])->values()->all()
        );

        return $counts['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<string, true> */
    private function referencedPaths(): array
    {
        return Document::query()->pluck('file_path')
            ->merge(FuelDocument::query()->pluck('file_path'))
            ->map(fn ($path) => ltrim(str_replace('\\', '/', (string) $path), '/'))
            ->filter()
            ->mapWithKeys(fn (string $path) => [$path => true])
            ->all();
    }
}
