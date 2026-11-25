<?php

namespace App\Services;

use App\Models\DefectReport;
use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Str;

class RequestEditedNotificationService
{
    private const DEFECT_FIELDS = [
        'vehicle_id' => 'Vehicle',
        'defect_date' => 'Defect date',
        'severity' => 'Severity',
        'description' => 'Description',
        'additional_notes' => 'Additional notes',
    ];

    private const FUEL_FIELDS = [
        'slip_number' => 'Slip number',
        'date' => 'Date',
        'charged_to' => 'Charged to',
        'driver_name' => 'Driver',
        'plate_number' => 'Vehicle',
        'passenger_name' => 'Authorized passenger',
        'destinations' => 'Places to visit',
        'approved_by' => 'Approved by',
        'quantity' => 'Quantity',
        'unit' => 'Unit',
        'particulars' => 'Particulars',
        'purpose' => 'Purpose',
        'dept_head_id' => 'Department head',
    ];

    /**
     * @param array<string, mixed> $original
     * @param array<int, array<string, mixed>>|null $oldItems
     * @param array<int, array<string, mixed>>|null $newItems
     */
    public function notifyDefect(
        DefectReport $defect,
        User $editor,
        array $original,
        ?array $oldItems = null,
        ?array $newItems = null,
    ): void {
        $changes = $this->changesFor($original, $defect->getAttributes(), self::DEFECT_FIELDS, ['defect_date'], ['vehicle_id']);

        if ($oldItems !== null && $newItems !== null && $this->normalizeItems($oldItems) !== $this->normalizeItems($newItems)) {
            $changes[] = [
                'label' => 'Requested items',
                'old' => $this->formatItems($oldItems),
                'new' => $this->formatItems($newItems),
            ];
        }

        if ($changes === []) {
            return;
        }

        $defect->loadMissing(['reporter', 'vehicle']);
        $department = $defect->department ?: $defect->reporter?->department;
        $vehicle = $defect->vehicle?->vehicle_display_identifier
            ?? $defect->vehicle?->plate_number
            ?? 'N/A';

        $this->notifyRecipients(
            ownerId: $defect->reported_by,
            department: $department,
            editor: $editor,
            type: 'defect_edited',
            title: 'Defect Request Edited',
            reference: $defect->ref_number,
            vehicle: $vehicle,
            requestId: $defect->defect_report_id,
            changes: $changes,
            requestLink: ['defect_report_id' => $defect->defect_report_id, 'vehicle_id' => $defect->vehicle_id],
        );
    }

    /** @param array<string, mixed> $original */
    public function notifyFuel(FuelWithdrawalSlip $slip, User $editor, array $original): void
    {
        $changes = $this->changesFor($original, $slip->getAttributes(), self::FUEL_FIELDS, ['date'], [], ['quantity'], ['dept_head_id']);

        if ($changes === []) {
            return;
        }

        $slip->loadMissing('creator');
        $reference = '#'.($slip->slip_number ?: str_pad((string) $slip->fuel_withdrawal_slip_id, 4, '0', STR_PAD_LEFT));

        $this->notifyRecipients(
            ownerId: $slip->user_id,
            department: $slip->creator?->department,
            editor: $editor,
            type: 'fuel_edited',
            title: 'Withdrawal Slip Edited',
            reference: $reference,
            vehicle: $slip->plate_number ?: 'N/A',
            requestId: $slip->fuel_withdrawal_slip_id,
            changes: $changes,
            requestLink: ['fuel_withdrawal_slip_id' => $slip->fuel_withdrawal_slip_id],
        );
    }

    /**
     * @param array<string, mixed> $original
     * @param array<string, mixed> $current
     * @param array<string, string> $fields
     * @param array<int, string> $dateFields
     * @param array<int, string> $vehicleFields
     * @param array<int, string> $decimalFields
     * @param array<int, string> $userFields
     * @return array<int, array{label: string, old: string, new: string}>
     */
    private function changesFor(
        array $original,
        array $current,
        array $fields,
        array $dateFields = [],
        array $vehicleFields = [],
        array $decimalFields = [],
        array $userFields = [],
    ): array {
        $changes = [];

        foreach ($fields as $field => $label) {
            $old = $original[$field] ?? null;
            $new = $current[$field] ?? null;

            if ($this->comparable($old) === $this->comparable($new)) {
                continue;
            }

            $changes[] = [
                'label' => $label,
                'old' => $this->formatValue($old, in_array($field, $dateFields, true), in_array($field, $vehicleFields, true), in_array($field, $decimalFields, true), in_array($field, $userFields, true)),
                'new' => $this->formatValue($new, in_array($field, $dateFields, true), in_array($field, $vehicleFields, true), in_array($field, $decimalFields, true), in_array($field, $userFields, true)),
            ];
        }

        return $changes;
    }

    /**
     * @param array<int, array{label: string, old: string, new: string}> $changes
     * @param array<string, int|null> $requestLink
     */
    private function notifyRecipients(
        ?int $ownerId,
        ?string $department,
        User $editor,
        string $type,
        string $title,
        string $reference,
        string $vehicle,
        int $requestId,
        array $changes,
        array $requestLink,
    ): void {
        $recipientIds = collect();

        if ($ownerId) {
            $recipientIds->push((int) $ownerId);
        }

        if ($department) {
            $headIds = User::query()
                ->where('department', $department)
                ->where(function ($query): void {
                    $query->where('role', 'department_head')
                        ->orWhere('secondary_role', 'department_head');
                })
                ->pluck('user_id');
            $recipientIds = $recipientIds->merge($headIds);
        }

        $role = $this->roleLabel($editor->currentRole());
        $data = [
            'editor_id' => $editor->user_id,
            'editor_name' => $editor->name,
            'editor_role' => $role,
            'request_id' => $requestId,
            'reference' => $reference,
            'vehicle' => $vehicle,
            'changes' => $changes,
        ];
        $changedLabels = collect($changes)->pluck('label')->implode(', ');

        foreach ($recipientIds->unique()->reject(fn ($id) => (int) $id === (int) $editor->user_id) as $recipientId) {
            Notification::create([
                'user_id' => $recipientId,
                ...$requestLink,
                'title' => $title,
                'message' => "{$role} {$editor->name} edited request {$reference} for vehicle {$vehicle}. Changed: {$changedLabels}.",
                'expiry_type' => $type,
                'data' => $data,
                'is_read' => false,
                'sent_at' => now(),
            ]);
        }
    }

    private function comparable(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return trim((string) $value);
    }

    private function formatValue(mixed $value, bool $isDate = false, bool $isVehicle = false, bool $isDecimal = false, bool $isUser = false): string
    {
        if ($value === null || $value === '') {
            return 'None';
        }

        if ($isVehicle) {
            $vehicle = Vehicle::find($value);

            return $vehicle?->vehicle_display_identifier ?? "Vehicle #{$value}";
        }

        if ($isDate) {
            return Carbon::parse($value)->format('M d, Y');
        }

        if ($isDecimal) {
            return number_format((float) $value, 2, '.', '');
        }

        if ($isUser) {
            return User::find($value)?->name ?? "User #{$value}";
        }

        return Str::limit(preg_replace('/\s+/u', ' ', trim((string) $value)) ?: 'None', 160);
    }

    /** @param array<int, array<string, mixed>> $items */
    private function normalizeItems(array $items): array
    {
        return collect($items)->map(fn ($item) => [
            'quantity' => (int) ($item['quantity'] ?? 0),
            'unit' => trim((string) ($item['unit'] ?? '')),
            'particulars' => trim((string) ($item['particulars'] ?? '')),
            'estimated_cost' => ($item['estimated_cost'] ?? '') === '' ? null : number_format((float) $item['estimated_cost'], 2, '.', ''),
            'remarks' => trim((string) ($item['remarks'] ?? '')),
        ])->values()->all();
    }

    /** @param array<int, array<string, mixed>> $items */
    private function formatItems(array $items): string
    {
        if ($items === []) {
            return 'None';
        }

        $text = collect($this->normalizeItems($items))->map(function ($item): string {
            $cost = $item['estimated_cost'] !== null ? ", cost {$item['estimated_cost']}" : '';

            return "{$item['quantity']} {$item['unit']} {$item['particulars']}{$cost}; {$item['remarks']}";
        })->implode(' | ');

        return Str::limit($text, 240);
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'department_head' => 'Department Head',
            'staff1', 'fuel_staff' => 'Fuel Staff',
            'staff2' => 'Maintenance Staff',
            'driver' => 'Driver',
            default => Str::headline($role),
        };
    }
}
