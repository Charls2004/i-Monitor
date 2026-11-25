<?php

namespace App\Services;

use App\Models\FuelWithdrawalSlip;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;

class FuelWorkflowNotificationService
{
    public function created(FuelWithdrawalSlip $slip): void
    {
        $creator = $slip->createdBy;
        $recipients = collect([$slip->creator])->filter();

        if ($slip->created_by_role === 'driver') {
            $recipients = $recipients->merge(app(FuelDepartmentRouter::class)->reviewers($slip));
            $title = 'Withdrawal Slip Pending Approval';
        } elseif ($slip->created_by_role === 'department_head') {
            $recipients = $recipients->merge(User::where('role', 'fuel_staff')->where('is_active', true)->get());
            if ((int) $creator?->department_id !== (int) $slip->requesting_department_id) {
                $recipients = $recipients->merge($this->departmentHeads($slip->requesting_department_id));
            }
            $title = 'Withdrawal Slip Pending Fuel Staff Approval';
        } else {
            $recipients = $recipients->merge($this->departmentHeads($slip->requesting_department_id));
            $title = 'Withdrawal Slip Created';
        }

        $recipients = $recipients->merge($this->externalDepartmentHeads($slip));

        $this->send($slip, $recipients, 'created', $title, $creator);
    }

    public function final(FuelWithdrawalSlip $slip, string $outcome, User $actor): void
    {
        $recipients = collect([$slip->creator]);
        $recipients = $recipients->merge($this->externalDepartmentHeads($slip));
        $this->send($slip, $recipients, 'final_'.$outcome.'_r'.$slip->revision_count, 'Withdrawal Slip '.ucfirst($outcome), $actor);
    }

    public function stageOneApproved(FuelWithdrawalSlip $slip, User $actor): void
    {
        $recipients = User::where('role', 'fuel_staff')->where('is_active', true)->get()
            ->push($slip->creator)->filter();
        $this->send($slip, $recipients, 'stage_one_approved_r'.$slip->revision_count, 'Withdrawal Slip Approved by Department Head', $actor);
    }

    public function fuelRecordCreated(FuelWithdrawalSlip $slip, User $actor): void
    {
        $recipients = $this->externalDepartmentHeads($slip);
        if ($recipients->isEmpty()) return;
        $this->send($slip, $recipients, 'fuel_record_created', 'Fuel Record Created', $actor);
    }

    public function vehicleDepartmentChanged(FuelWithdrawalSlip $slip, User $actor): void
    {
        if (! $slip->vehicle_department_id
            || (int) $slip->vehicle_department_id === (int) $slip->requesting_department_id) return;

        $this->send(
            $slip,
            $this->departmentHeads($slip->vehicle_department_id),
            'vehicle_department_changed_r'.$slip->revision_count.'_d'.$slip->vehicle_department_id,
            "Driver's Trip Ticket Uses Your Department Vehicle",
            $actor,
        );
    }

    private function departmentHeads(?int $departmentId): Collection
    {
        if (! $departmentId) return collect();
        return User::query()->where('department_id', $departmentId)->where('is_active', true)
            ->where(fn ($query) => $query->where('role', 'department_head')->orWhere('secondary_role', 'department_head'))->get();
    }

    private function externalDepartmentHeads(FuelWithdrawalSlip $slip): Collection
    {
        $departments = collect([
            $slip->driver_home_department_id,
            $slip->vehicle_department_id,
        ])->filter(fn ($id) => $id && (int) $id !== (int) $slip->requesting_department_id)->unique();

        return $departments->flatMap(fn ($id) => $this->departmentHeads((int) $id));
    }

    private function send(FuelWithdrawalSlip $slip, Collection $recipients, string $event, string $title, ?User $actor): void
    {
        $slip->loadMissing(['homeDepartment', 'requestingDepartment', 'vehicleDepartment', 'createdBy', 'creator']);
        $details = [
            'slip_number' => $slip->slip_number,
            'creator' => $slip->createdBy?->name ?? $actor?->name,
            'creator_department' => $slip->createdBy?->departmentRecord?->name ?? $slip->createdBy?->department,
            'driver' => $slip->creator?->name ?? $slip->driver_name,
            'home_department' => $slip->homeDepartment?->name,
            'requesting_department' => $slip->requestingDepartment?->name,
            'vehicle' => $slip->plate_number,
            'vehicle_department' => $slip->vehicleDepartment?->name,
            'passenger_name' => $slip->passenger_name,
            'destinations' => $slip->destinations,
            'purpose' => $slip->purpose,
            'quantity' => $slip->quantity !== null ? trim(number_format((float) $slip->quantity, 2)).' '.$slip->unit : null,
            'charged_to' => $slip->charged_to,
            'status' => $slip->status,
        ];
        $eventKey = "fuel:{$slip->getKey()}:{$event}";

        $recipients->filter()->unique('user_id')->each(function (User $recipient) use ($slip, $eventKey, $title, $details): void {
            if (Notification::where('user_id', $recipient->user_id)->where('fuel_withdrawal_slip_id', $slip->getKey())
                ->where('event_key', $eventKey)->exists()) return;

            $effectiveTitle = $title;
            if ((int) $recipient->user_id === (int) $slip->user_id && $slip->created_by_role !== 'driver') {
                $effectiveTitle = 'Withdrawal Slip Created for You';
            } elseif ((int) $recipient->department_id === (int) $slip->vehicle_department_id
                && (int) $slip->vehicle_department_id !== (int) $slip->requesting_department_id) {
                $effectiveTitle = "Driver's Trip Ticket Uses Your Department Vehicle";
            } elseif (in_array($slip->created_by_role, ['admin', 'fuel_staff'], true)
                && (int) $recipient->department_id === (int) $slip->requesting_department_id) {
                $effectiveTitle = 'Withdrawal Slip Created on Your Behalf';
            }

            Notification::create([
                'user_id' => $recipient->user_id,
                'fuel_withdrawal_slip_id' => $slip->getKey(),
                'expiry_type' => 'fuel_workflow',
                'title' => $effectiveTitle,
                'message' => "Withdrawal slip #{$slip->slip_number}: {$slip->status}",
                'data' => ['event_key' => $eventKey, 'template' => 'fuel_workflow', 'details' => $details],
                'event_key' => $eventKey,
                'is_read' => false,
                'sent_at' => now(),
            ]);
        });
    }
}
