<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelTripTicket extends Model
{
    protected $primaryKey = 'fuel_trip_ticket_id';

    protected $fillable = [
        'fuel_record_id',
        'driver_name',
        'government_car',
        'plate_number',
        'authorized_passenger',
        'places_visited',
        'purpose',
        'time_departure_office',
        'issued_by_office',
        'time_departure_from',
        'time_arrival_office',
        'approx_distance',
        'approx_distance_km',
        'distance_unit',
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
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'gas_balance_a' => 'decimal:2',
            'approx_distance_km' => 'decimal:2',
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
        ];
    }

    public function fuelRecord(): BelongsTo
    {
        return $this->belongsTo(FuelRecord::class, 'fuel_record_id', 'fuel_record_id');
    }
}
