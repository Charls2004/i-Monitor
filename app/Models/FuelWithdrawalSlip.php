<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelWithdrawalSlip extends Model
{
    protected $primaryKey = 'fuel_withdrawal_slip_id';

    protected $fillable = [
        'fuel_record_id',
        'slip_number',
        'date',
        'charged_to',
        'driver_name',
        'plate_number',
        'approved_by',
        'issued_by',
        'quantity',
        'unit',
        'particulars',
        'purpose',
        'is_archived',
        'status',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'decimal:2',
            'is_archived' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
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
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function scopeStandalone($query)
    {
        // Only slips created on the Withdrawal Slip page (not fuel-record-only copies)
        return $query->whereNotNull('issued_by');
    }

    public function scopeAvailableForRecord($query)
    {
        return $query->standalone()->active()->whereNull('fuel_record_id');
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
