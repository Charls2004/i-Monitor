<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'notification_id';

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'title',
        'message',
        'data',
        'event_key',
        'is_read',
        'expiry_type',
        'due_date',
        'sent_at',
        'defect_report_id',
        'fuel_withdrawal_slip_id',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'data' => 'array',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function defectReport()
    {
        return $this->belongsTo(DefectReport::class, 'defect_report_id', 'defect_report_id');
    }

    public function withdrawalSlip()
    {
        return $this->belongsTo(FuelWithdrawalSlip::class, 'fuel_withdrawal_slip_id', 'fuel_withdrawal_slip_id');
    }

    public function scopeUnreadForDepartmentHead(Builder $query, User $user): Builder
    {
        return $this->scopeForDepartmentHead($query, $user)->where('is_read', false);
    }

    public function scopeForDepartmentHead(Builder $query, User $user): Builder
    {
        return $query
            ->where('user_id', $user->user_id)
            ->where(function (Builder $query) use ($user): void {
                $query->whereHas('withdrawalSlip', function (Builder $slips) use ($user): void {
                    $slips->where(function (Builder $departmentQuery) use ($user): void {
                        $departmentQuery->where('requesting_department_id', $user->department_id)
                            ->orWhere('driver_home_department_id', $user->department_id)
                            ->orWhere('vehicle_department_id', $user->department_id);
                    });
                })->orWhereHas('defectReport', function (Builder $defects) use ($user): void {
                    $defects->where(function (Builder $departmentQuery) use ($user): void {
                        $departmentQuery->where('department', $user->department)
                            ->orWhereHas('reporter', fn (Builder $reporter) => $reporter->where('department_id', $user->department_id));
                    });
                })->orWhereHas('vehicle', function (Builder $vehicles) use ($user): void {
                    $vehicles->whereRaw('LOWER(TRIM(department)) = ?', [mb_strtolower(trim((string) $user->department))]);
                });
            });
    }

}
