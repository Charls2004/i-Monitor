<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Maintenance extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'maintenance_id';

    protected $fillable = [
        'vehicle_id',
        'defect_report_id',
        'requested_by',
        'description',
        'service_provider',
        'total_cost',
        'maintenance_date',
        'is_done',
        'is_paid',
        'repaired_at',
        'repaired_by',
        'archived_at',
    ];

    protected $casts = [
        'maintenance_date' => 'date',
        'is_done' => 'boolean',
        'is_paid' => 'boolean',
        'repaired_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(MaintenancePart::class, 'maintenance_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'maintenance_id', 'maintenance_id');
    }

    /** The defect report that originated this maintenance record (if any) */
    public function defectReport(): BelongsTo
    {
        return $this->belongsTo(DefectReport::class, 'defect_report_id', 'defect_report_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by', 'user_id');
    }
}

