<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelReceipt extends Model
{
    protected $primaryKey = 'fuel_receipt_id';

    protected $fillable = [
        'fuel_record_id',
        'receipt_reference',
        'receipt_date',
        'amount',
        'liters',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'amount' => 'decimal:2',
            'liters' => 'decimal:2',
        ];
    }

    public function fuelRecord(): BelongsTo
    {
        return $this->belongsTo(FuelRecord::class, 'fuel_record_id', 'fuel_record_id');
    }
}
