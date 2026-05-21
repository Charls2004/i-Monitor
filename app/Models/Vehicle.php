<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    protected $fillable = [
        'plate_number',
        'vehicle_type',
        'classification_model',
        'assigned_to',
        'specifications',
        'status',
        'image_path',
        'qr_code_path',
    ];

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function latestRegistration(): HasOne
    {
        return $this->hasOne(Registration::class)->latestOfMany();
    }

    public function insurances(): HasMany
    {
        return $this->hasMany(Insurance::class);
    }

    public function latestInsurance(): HasOne
    {
        return $this->hasOne(Insurance::class)->latestOfMany();
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return storage_public_url($this->image_path);
    }

    public function getQrCodeUrlAttribute(): ?string
    {
        return storage_public_url($this->qr_code_path);
    }
}
