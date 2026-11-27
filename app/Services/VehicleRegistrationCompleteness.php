<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Support\Str;

class VehicleRegistrationCompleteness
{
    /** Keys skipped for floater vehicles (add-vehicle form & assessment). */
    public const FLOATER_EXCLUDED_KEYS = [
        'plate_number',
        'or_number',
        'cr_number',
        'issue_date',
        'expiry_date',
        'or_document',
        'cr_document',
    ];

    /** @var array<string, array{label: string, group: string}> */
    private const CHECKS = [
        'vehicle_type' => ['label' => 'Vehicle category', 'group' => 'Vehicle profile'],
        'file_no' => ['label' => 'File number', 'group' => 'Vehicle profile'],
        'plate_number' => ['label' => 'Plate number', 'group' => 'Vehicle profile'],
        'specific_vehicle_type' => ['label' => 'Specific vehicle type', 'group' => 'Vehicle profile'],
        'classification_model' => ['label' => 'Classification / model', 'group' => 'Vehicle profile'],
        'assigned_to' => ['label' => 'Assigned to', 'group' => 'Vehicle profile'],
        'status' => ['label' => 'Status', 'group' => 'Vehicle profile'],
        'engine_number' => ['label' => 'Engine number', 'group' => 'Vehicle profile'],
        'chassis_number' => ['label' => 'Chassis / serial number', 'group' => 'Vehicle profile'],
        'color' => ['label' => 'Color', 'group' => 'Vehicle profile'],
        'vehicle_image' => ['label' => 'Vehicle photo', 'group' => 'Vehicle profile'],
        'or_number' => ['label' => 'OR number', 'group' => 'LTO registration'],
        'cr_number' => ['label' => 'CR number', 'group' => 'LTO registration'],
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
        $vehicle->loadMissing(['documents', 'latestRegistration', 'latestInsurance']);

        $registration = $vehicle->latestRegistration;
        $documents = $vehicle->documents;

        $status = [
            'vehicle_type' => filled($vehicle->vehicle_type),
            'file_no' => filled($vehicle->file_no),
            'plate_number' => filled($vehicle->plate_number),
            'specific_vehicle_type' => filled($vehicle->specific_vehicle_type),
            'classification_model' => filled($vehicle->classification_model),
            'assigned_to' => filled($vehicle->assigned_to),
            'status' => filled($vehicle->status),
            'engine_number' => filled($vehicle->engine_number),
            'chassis_number' => filled($vehicle->chassis_number),
            'color' => filled($vehicle->color),
            'vehicle_image' => filled($vehicle->image_path),
            'or_number' => self::hasValidRegistrationField($registration?->or_number),
            'cr_number' => self::hasValidRegistrationField($registration?->cr_number),
            'issue_date' => filled($registration?->issue_date),
            'expiry_date' => filled($registration?->expiry_date),
            'or_document' => $documents->contains(fn ($document) => $document->document_type === 'or_document' && filled($document->file_path)),
            'cr_document' => $documents->contains(fn ($document) => $document->document_type === 'cr_document' && filled($document->file_path)),
            'insurance_provider' => self::hasValidRegistrationField($vehicle->latestInsurance?->provider),
            'insurance_policy_number' => self::hasValidRegistrationField($vehicle->latestInsurance?->policy_number),
            'insurance_issue_date' => filled($vehicle->latestInsurance?->issue_date),
            'insurance_expiry_date' => filled($vehicle->latestInsurance?->expiry_date),
            'insurance_document' => $documents->contains(fn ($document) => $document->document_type === 'insurance_document' && filled($document->file_path)),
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
