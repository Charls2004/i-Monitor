<?php

namespace App\Services;

use App\Models\DefectReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Str;

class DefectWorkflowNotificationService
{
    public function notifyReadyForStaff(DefectReport $defect, User $head, bool $notifyDriver = true): void
    {
        $defect->loadMissing('vehicle');
        $vehicle = $defect->vehicle?->display_identifier ?? $defect->vehicle?->plate_number ?? 'vehicle';

        foreach (User::query()->whereIn('role', ['staff2', 'admin'])->get() as $staff) {
            if ((int) $staff->user_id === (int) $head->user_id) {
                continue;
            }

            Notification::create([
                'user_id' => $staff->user_id,
                'vehicle_id' => $defect->vehicle_id,
                'defect_report_id' => $defect->defect_report_id,
                'title' => 'Defect Report Update',
                'message' => "New defect report ({$defect->ref_number}) approved for vehicle {$vehicle}. Awaiting maintenance processing.",
                'expiry_type' => 'defect_ready_for_staff',
                'sent_at' => now(),
            ]);
        }

        if ($notifyDriver && (int) $defect->reported_by !== (int) $head->user_id) {
            Notification::create([
                'user_id' => $defect->reported_by,
                'vehicle_id' => $defect->vehicle_id,
                'defect_report_id' => $defect->defect_report_id,
                'title' => 'Defect Report Approved',
                'message' => "Your defect report ({$defect->ref_number}) has been approved by {$head->name}, your department head, and sent to maintenance staff.",
                'expiry_type' => 'defect_approved',
                'sent_at' => now(),
            ]);
        }
    }

    public function notifyDeclined(DefectReport $defect, User $decliner, string $feedback): void
    {
        $defect->loadMissing(['vehicle', 'reporter']);
        $vehicle = $defect->vehicle?->display_identifier ?? $defect->vehicle?->plate_number ?? 'vehicle';
        $role = $this->roleLabel($decliner->currentRole());
        $recipientIds = collect([$defect->reported_by]);

        if (in_array($decliner->currentRole(), ['staff2', 'admin'], true)) {
            $department = $defect->department ?: $defect->reporter?->department;
            $recipientIds = $recipientIds->merge(
                User::query()
                    ->where('department', $department)
                    ->where(function ($query): void {
                        $query->where('role', 'department_head')
                            ->orWhere('secondary_role', 'department_head');
                    })
                    ->pluck('user_id')
            );
        }

        foreach ($recipientIds->filter()->unique()->reject(fn ($id) => (int) $id === (int) $decliner->user_id) as $recipientId) {
            Notification::create([
                'user_id' => $recipientId,
                'vehicle_id' => $defect->vehicle_id,
                'defect_report_id' => $defect->defect_report_id,
                'expiry_type' => 'defect_declined',
                'title' => 'Defect Report Declined',
                'message' => "{$role} {$decliner->name} declined defect request {$defect->ref_number} for vehicle {$vehicle}. Feedback: {$feedback}",
                'data' => [
                    'decliner_id' => $decliner->user_id,
                    'decliner_name' => $decliner->name,
                    'decliner_role' => $role,
                    'reference' => $defect->ref_number,
                    'vehicle' => $vehicle,
                    'feedback' => $feedback,
                ],
                'is_read' => false,
                'sent_at' => now(),
            ]);
        }
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'department_head' => 'Department Head',
            'staff2' => 'Maintenance Staff',
            default => Str::headline($role),
        };
    }
}
