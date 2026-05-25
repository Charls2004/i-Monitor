<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Support\Str;

class VehicleRegistrationCompleteness
{
    /** Keys skipped for floater vehicles (add-vehicle form & assessment). */
    public const FLOATER_EXCLUDED_KEYS = [
        'or_number',
        'cr_number',
        'issue_date',
        'expiry_date',
        'or_document',
        'cr_document',
    ];

    /** @var array<string, array{label: string, group: string}> */
    private const CHECKS = [
        'classification_model' => ['label' => 'Classification / model', 'group' => 'Vehicle profile'],
        'assigned_to' => ['label' => 'Assigned to', 'group' => 'Vehicle profile'],
        'vehicle_image' => ['label' => 'Vehicle photo', 'group' => 'Vehicle profile'],
        'or_number' => ['label' => 'OR number', 'group' => 'LTO registration'],
        'cr_number' => ['label' => 'CR number', 'group' => 'LTO registration'],
        'issue_date' => ['label' => 'Issue date', 'group' => 'LTO registration'],
        'expiry_date' => ['label' => 'Expiry date', 'group' => 'LTO registration'],
        'or_document' => ['label' => 'OR document upload', 'group' => 'Documents'],
        'cr_document' => ['label' => 'CR document upload', 'group' => 'Documents'],
    ];

    /**
     * @return array{
     *     percent: int,
     *     is_complete: bool,
     *     complete_count: int,
     *     total_count: int,
     *     missing: list<array{key: string, label: string, group: string}>,
     *     groups: array<string, array{complete: int, total: int}>
     * }
     */
    public static function assess(Vehicle $vehicle): array
    {
        $vehicle->loadMissing(['documents', 'latestRegistration']);

        $registration = $vehicle->latestRegistration;
        $documents = $vehicle->documents;

        $status = [
            'classification_model' => filled($vehicle->classification_model),
            'assigned_to' => filled($vehicle->assigned_to),
            'vehicle_image' => filled($vehicle->image_path),
            'or_number' => self::hasValidRegistrationField($registration?->or_number),
            'cr_number' => self::hasValidRegistrationField($registration?->cr_number),
            'issue_date' => filled($registration?->issue_date),
            'expiry_date' => filled($registration?->expiry_date),
            'or_document' => $documents->contains('document_type', 'or_document'),
            'cr_document' => $documents->contains('document_type', 'cr_document'),
        ];

        return self::buildResult($status, $vehicle->vehicle_type === 'floater');
    }

    /**
     * @return array<string, array{label: string, group: string}>
     */
    public static function checkDefinitions(): array
    {
        return self::CHECKS;
    }

    /**
     * @param  array<string, bool>  $status
     * @return array{
     *     percent: int,
     *     is_complete: bool,
     *     complete_count: int,
     *     total_count: int,
     *     missing: list<array{key: string, label: string, group: string}>,
     *     groups: array<string, array{complete: int, total: int}>
     * }
     */
    public static function buildResult(array $status, bool $isFloater): array
    {
        $missing = [];
        $groups = [];
        $applicable = 0;
        $complete = 0;

        foreach (self::CHECKS as $key => $meta) {
            if ($isFloater && in_array($key, self::FLOATER_EXCLUDED_KEYS, true)) {
                continue;
            }

            $applicable++;
            $group = $meta['group'];
            $groups[$group] ??= ['complete' => 0, 'total' => 0];
            $groups[$group]['total']++;

            if (! empty($status[$key])) {
                $complete++;
                $groups[$group]['complete']++;
            } else {
                $missing[] = [
                    'key' => $key,
                    'label' => $meta['label'],
                    'group' => $group,
                ];
            }
        }

        $percent = $applicable > 0 ? (int) round(($complete / $applicable) * 100) : 100;

        return [
            'percent' => $percent,
            'is_complete' => $missing === [],
            'complete_count' => $complete,
            'total_count' => $applicable,
            'missing' => $missing,
            'groups' => $groups,
        ];
    }

    public static function isValidRegistrationValue(?string $value): bool
    {
        return self::hasValidRegistrationField($value);
    }

    private static function hasValidRegistrationField(?string $value): bool
    {
        if (! filled($value)) {
            return false;
        }

        return ! in_array(Str::upper(trim($value)), ['PENDING', 'N/A', 'NA', 'TBD'], true);
    }
}
