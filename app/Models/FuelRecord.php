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
        'slip_id',
        'charged_to',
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

    public function sourceSlip(): BelongsTo
    {
        return $this->belongsTo(FuelWithdrawalSlip::class, 'slip_id', 'fuel_withdrawal_slip_id');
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
        return $this->receipt?->receipt_date?->format('F Y') ?? 'No receipt date';
    }

    public function getPricePerLiterAttribute(): float
    {
        $liters = (float) ($this->receipt?->liters ?? 0);
        if ($liters <= 0) {
            return 0.0;
        }
        return round((float) ($this->receipt?->amount ?? 0) / $liters, 2);
    }

    public function getRecordStatusAttribute(): string
    {
        if ((float) ($this->receipt?->liters ?? 0) <= 0 || ! $this->vehicle_id) {
            return 'Draft';
        }

        return 'Complete';
    }

    public function getReceiptLitersAttribute(): float
    {
        return (float) ($this->receipt?->liters ?? 0);
    }

    public function getReceiptAmountAttribute(): float
    {
        return (float) ($this->receipt?->amount ?? 0);
    }
}
