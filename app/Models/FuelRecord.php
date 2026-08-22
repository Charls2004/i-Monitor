<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelRecord extends Model
{
    protected $primaryKey = 'fuel_record_id';

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'record_year',
        'record_month',
        'liters',
        'expense_amount',
        'notes',
        'transaction_date',
        'is_archived',
        'approval_status',
        'approval_feedback',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'liters' => 'decimal:2',
            'expense_amount' => 'decimal:2',
            'record_year' => 'integer',
            'record_month' => 'integer',
            'transaction_date' => 'date',
            'is_archived' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(FuelDocument::class, 'fuel_record_id', 'fuel_record_id');
    }

    public function receipt(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FuelReceipt::class, 'fuel_record_id', 'fuel_record_id');
    }

    public function withdrawalSlip(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FuelWithdrawalSlip::class, 'fuel_record_id', 'fuel_record_id');
    }

    public function tripTicket(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FuelTripTicket::class, 'fuel_record_id', 'fuel_record_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
    }

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isDeclined(): bool
    {
        return $this->approval_status === 'declined';
    }

    public function getPeriodLabelAttribute(): string
    {
        return date('F Y', mktime(0, 0, 0, $this->record_month, 1, $this->record_year));
    }

    public function getPricePerLiterAttribute(): float
    {
        if ((float) $this->liters <= 0) {
            return 0.0;
        }
        return round($this->expense_amount / $this->liters, 2);
    }

    public function getRecordStatusAttribute(): string
    {
        // Require at least liters to move past Draft
        if ((float) $this->liters <= 0) {
            return 'Draft';
        }

        $docs = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();
        $types = $docs->pluck('document_type')->toArray();
        $required = ['receipt', 'withdrawal_slip', 'trip_ticket'];

        if (count(array_diff($required, $types)) !== 0) {
            return 'Incomplete'; // Missing document uploads
        }

        // Also check if structured relationships exist
        $hasReceipt = $this->relationLoaded('receipt') ? $this->receipt : $this->receipt()->first();
        $hasSlip = $this->relationLoaded('withdrawalSlip') ? $this->withdrawalSlip : $this->withdrawalSlip()->first();
        $hasTrip = $this->relationLoaded('tripTicket') ? $this->tripTicket : $this->tripTicket()->first();

        if (!$hasReceipt || !$hasSlip || !$hasTrip) {
            return 'Incomplete'; // Missing structured data
        }

        return 'Complete';
    }
}
