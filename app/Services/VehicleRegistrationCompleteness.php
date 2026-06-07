<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Support\Str;

class VehicleRegistrationCompleteness
{
    /** Keys skipped for floater vehicles (add-vehicle form & assessment). */
    public const FLOATER_EXCLUDED_KEYS = [
        'registration_number',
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
        'registration_number' => ['label' => 'Registration number', 'group' => 'LTO registration'],
        'issue_date' => ['label' => 'Issue date', 'group' => 'LTO registration'],
        'expiry_date' => ['label' => 'Expiry date', 'group' => 'LTO registration'],
        'or_document' => ['label' => 'Official Receipt (OR) upload', 'group' => 'Documents'],
        'cr_document' => ['label' => 'Certificate of Registration (CR) upload', 'group' => 'Documents'],
        'insurance_provider' => ['label' => 'Insurance provider', 'group' => 'Insurance'],
        'insurance_policy_number' => ['label' => 'Policy number', 'group' => 'Insurance'],
        'insurance_issue_date' => ['label' => 'Insurance issue date', 'group' => 'Insurance'],
        'insurance_expiry_date' => ['label' => 'Insurance expiry date', 'group' => 'Insurance'],
        'insurance_document' => ['label' => 'Insurance document upload', 'group' => 'Documents'],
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
            'registration_number' => self::hasValidRegistrationField($registration?->or_number) || self::hasValidRegistrationField($registration?->cr_number),
            'issue_date' => filled($registration?->issue_date),
            'expiry_date' => filled($registration?->expiry_date),
            'or_document' => $documents->contains('document_type', 'or_document'),
            'cr_document' => $documents->contains('document_type', 'cr_document'),
            'insurance_provider' => filled($vehicle->latestInsurance?->provider),
            'insurance_policy_number' => filled($vehicle->latestInsurance?->policy_number),
            'insurance_issue_date' => filled($vehicle->latestInsurance?->issue_date),
            'insurance_expiry_date' => filled($vehicle->latestInsurance?->expiry_date),
            'insurance_document' => $documents->contains('document_type', 'insurance_document'),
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
