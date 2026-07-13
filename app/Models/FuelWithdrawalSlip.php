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
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'decimal:2',
        ];
    }

    public function fuelRecord(): BelongsTo
    {
        return $this->belongsTo(FuelRecord::class, 'fuel_record_id', 'fuel_record_id');
    }
}
