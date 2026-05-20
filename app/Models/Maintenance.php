<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Maintenance extends Model
{
    protected $fillable = [
        'vehicle_id',
        'requested_by',
        'description',
        'inspection_type',
        'total_cost',
        'maintenance_date',
        'is_done',
        'is_paid',
    ];

    protected $casts = [
        'maintenance_date' => 'date',
        'is_done' => 'boolean',
        'is_paid' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(MaintenancePart::class);
    }
}
