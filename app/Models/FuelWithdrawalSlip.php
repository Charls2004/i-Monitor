<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelWithdrawalSlip extends Model
{
    public const TRIP_REMINDER_DAYS = 3;

    public const DRIVER_SECTION_FIELDS = [
        'time_departure_office', 'time_issued_office', 'time_departure_from',
        'time_arrival_office', 'approx_distance', 'gas_balance_a', 'gas_issued_b',
        'gas_purchased_c', 'gas_used_d', 'gas_ending_e', 'gear_oil', 'lube_oil',
        'grease', 'speedo_begin', 'speedo_end', 'speedo_distance', 'trip_remarks',
    ];

    public const DRIVER_EDITABLE_FIELDS = [
        'time_departure_office', 'time_issued_office', 'time_departure_from',
        'time_arrival_office', 'approx_distance', 'gas_balance_a',
        'gas_purchased_c', 'gas_used_d', 'gas_ending_e', 'gear_oil',
        'lube_oil', 'grease', 'speedo_begin', 'speedo_end',
        'speedo_distance', 'trip_remarks',
    ];

    protected $primaryKey = 'fuel_withdrawal_slip_id';

    protected $fillable = [
        'fuel_record_id',
        'slip_number',
        'date',
        'charged_to',
        'driver_name',
        'plate_number',
        'vehicle_id',
        'vehicle_department_id',
        'passenger_name',
        'destinations',
        'time_departure_office',
        'time_issued_office',
        'time_departure_from',
        'time_arrival_office',
        'approx_distance',
        'gas_balance_a',
        'gas_issued_b',
        'gas_purchased_c',
        'gas_used_d',
        'gas_ending_e',
        'gear_oil',
        'lube_oil',
        'grease',
        'speedo_begin',
        'speedo_end',
        'speedo_distance',
        'trip_remarks',
        'outside_lgu',
        'mayor_request_document_path',
        'mayor_request_document_name',
        'mayor_request_document_mime',
        'mayor_request_document_size',
        'mayor_request_document_uploaded_by',
        'mayor_request_document_uploaded_at',
        'approved_by',
        'issued_by',
        'quantity',
        'unit',
        'particulars',
        'purpose',
        'is_archived',
        'status',
        'feedback',
        'declined_by',
        'declined_by_role',
        'declined_at',
        'resubmitted_at',
        'revision_count',
        'dept_head_approved_at',
        'dept_head_id',
        'user_id',
        'created_by',
        'created_by_role',
        'driver_home_department_id',
        'requesting_department_id',
        'admin_fallback',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'decimal:2',
            'approx_distance' => 'decimal:2',
            'gas_balance_a' => 'decimal:2',
            'gas_issued_b' => 'decimal:2',
            'gas_purchased_c' => 'decimal:2',
            'gas_used_d' => 'decimal:2',
            'gas_ending_e' => 'decimal:2',
            'gear_oil' => 'decimal:2',
            'lube_oil' => 'decimal:2',
            'grease' => 'decimal:2',
            'speedo_begin' => 'decimal:2',
            'speedo_end' => 'decimal:2',
            'speedo_distance' => 'decimal:2',
            'is_archived' => 'boolean',
            'outside_lgu' => 'boolean',
            'mayor_request_document_size' => 'integer',
            'mayor_request_document_uploaded_at' => 'datetime',
            'dept_head_approved_at' => 'datetime',
            'declined_at' => 'datetime',
            'resubmitted_at' => 'datetime',
            'revision_count' => 'integer',
            'admin_fallback' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function departmentHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dept_head_id', 'user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function declinedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declined_by', 'user_id');
    }

    public function homeDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'driver_home_department_id', 'department_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function vehicleDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'vehicle_department_id', 'department_id');
    }

    public function requestingDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'requesting_department_id', 'department_id');
    }

    public function revisions()
    {
        return $this->hasMany(FuelWithdrawalSlipRevision::class, 'fuel_withdrawal_slip_id', 'fuel_withdrawal_slip_id');
    }

    public function isDepartmentHeadLocked(): bool
    {
        return $this->created_by_role === null
            || in_array($this->created_by_role, ['driver', 'department_head'], true);
    }

    public function fuelRecord(): BelongsTo
    {
        return $this->belongsTo(FuelRecord::class, 'fuel_record_id', 'fuel_record_id');
    }

    public function isUsedInRecord(): bool
    {
        return $this->fuel_record_id !== null;
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'pending_dept_head', 'pending_staff'], true);
    }

    public function isPendingDeptHead(): bool
    {
        return $this->status === 'pending_dept_head' || $this->status === 'pending';
    }

    public function isPendingStaff(): bool
    {
        return $this->status === 'pending_staff';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function needsTripReminder(): bool
    {
        if (! $this->isPending() || $this->is_archived || ! $this->date) {
            return false;
        }

        $today = today(config('app.timezone'));
        $tripDate = $this->date->toDateString();

        return $tripDate >= $today->toDateString()
            && $tripDate <= $today->addDays(self::TRIP_REMINDER_DAYS)->toDateString();
    }

    public function isDeclined(): bool
    {
        return in_array($this->status, ['declined', 'rejected'], true);
    }

    public function isRevised(): bool
    {
        return $this->resubmitted_at !== null;
    }

    public function scopeStandalone($query)
    {
        // Only slips created on the Withdrawal Slip page (not fuel-record-only copies)
        return $query->whereNotNull('issued_by');
    }

    public function scopeAvailableForRecord($query)
    {
        return $query->standalone()->active()->where('status', 'approved')
            ->whereNull('fuel_record_id')
            ->whereNotExists(function ($records) {
                $records->selectRaw('1')->from('fuel_records')
                    ->whereColumn('fuel_records.slip_id', 'fuel_withdrawal_slips.fuel_withdrawal_slip_id');
            });
    }

    public function scopeActive($query)
    {
        return $query->where('is_archived', false);
    }

    public function scopeArchived($query)
    {
        return $query->where('is_archived', true);
    }
}
