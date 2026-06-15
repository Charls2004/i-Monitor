<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'vehicle_id';

    protected $fillable = [
        'plate_number',
        'vehicle_type',
        'specific_vehicle_type',
        'classification_model',
        'assigned_to',
        'specification',
        'color',
        'status',
        'remarks',
        'image_path',
        'qr_code_path',
    ];


    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'vehicle_id');
    }

    public function latestRegistration(): HasOne
    {
        return $this->hasOne(Registration::class, 'vehicle_id')->latestOfMany('registration_id');
    }

    public function insurances(): HasMany
    {
        return $this->hasMany(Insurance::class, 'vehicle_id');
    }

    public function latestInsurance(): HasOne
    {
        return $this->hasOne(Insurance::class, 'vehicle_id')->latestOfMany('insurance_id');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'vehicle_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'vehicle_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return storage_public_url($this->image_path);
    }

    public function getQrCodeUrlAttribute(): ?string
    {
        return storage_public_url($this->qr_code_path);
    }

    public function getDisplayIdentifierAttribute(): string
    {
        if ($this->vehicle_type !== 'floater') {
            return $this->plate_number ?? 'No plate number';
        }

        $specs = trim($this->specifications ?? '');
        if (empty($specs)) {
            return 'No identifier available';
        }

        $parts = array_map('trim', explode(',', $specs));
        if (count($parts) > 0 && !empty($parts[0])) {
            return $parts[0];
        }

        if (count($parts) > 1 && !empty($parts[1])) {
            return $parts[1];
        }

        return $specs;
    }

    public function getMaintenanceIdentifierAttribute(): string
    {
        if ($this->vehicle_type !== 'floater') {
            return $this->plate_number ?? 'No plate number';
        }

        $specs = trim($this->specifications ?? '');
        if (empty($specs)) {
            return 'No engine number available';
        }

        $parts = array_map('trim', explode(',', $specs));
        if (count($parts) > 1 && !empty($parts[1])) {
            return $parts[1]; // Engine Number
        }

        return 'No engine number available';
    }
}
