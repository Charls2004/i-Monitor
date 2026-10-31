<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelDocument extends Model
{
    protected $primaryKey = 'fuel_document_id';

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'fuel_record_id',
        'document_type',
        'file_path',
        'original_filename',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function fuelRecord(): BelongsTo
    {
        return $this->belongsTo(FuelRecord::class, 'fuel_record_id', 'fuel_record_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path
            ? route('private-fuel-documents.show', $this)
            : null;
    }
}
