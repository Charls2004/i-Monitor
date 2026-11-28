<?php

namespace App\Models;

use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'vehicle_id';

    protected $fillable = [
        'file_no',
        'plate_number',
        'vehicle_type',
        'specific_vehicle_type',
        'classification_model',
        'assigned_to',
        'specifications',
        'remarks',
        'department',
        'chassis_number',
        'brand',
        'model',
        'color',
        'status',
        'image_path',
        'qr_code_path',
        'fuel_service_category',
        'engine_number',
        'serial_number',
        'body_number',
        'created_by_user_id',
    ];

    public function tripTicketRestriction(): ?string
    {
        $remarks = mb_strtolower(trim((string) $this->remarks));

        if ($this->status === 'unserviceable' || $remarks === 'unserviceable') {
            return 'Unserviceable';
        }

        return $remarks === 'to repair' ? 'To Repair' : null;
    }



    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'vehicle_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(VehicleStatusHistory::class, 'vehicle_id', 'vehicle_id');
    }

    public function latestStatusHistory(): HasOne
    {
        return $this->hasOne(VehicleStatusHistory::class, 'vehicle_id', 'vehicle_id')->latestOfMany('id');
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

    public function openRepairs(): HasMany
    {
        return $this->maintenances()
            ->where('is_paid', false)
            ->whereNull('repaired_at')
            ->whereNull('archived_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'vehicle_id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'user_id');
    }

    public function fuelStaffAssignments(): HasMany
    {
        return $this->hasMany(FuelStaffAsset::class, 'vehicle_id', 'vehicle_id');
    }

    public function managingFuelStaff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'fuel_staff_assets', 'vehicle_id', 'user_id', 'vehicle_id', 'user_id')
            ->withTimestamps()
            ->withPivot(['fuel_staff_asset_id', 'assigned_by_user_id']);
    }

    public function fuelRecords(): HasMany
    {
        return $this->hasMany(FuelRecord::class, 'vehicle_id', 'vehicle_id');
    }

    public function driverAssignments(): HasMany
    {
        return $this->hasMany(DriverVehicleAssignment::class, 'vehicle_id', 'vehicle_id');
    }

    public function defectReports(): HasMany
    {
        return $this->hasMany(DefectReport::class, 'vehicle_id', 'vehicle_id');
    }

    public function fuelDocuments(): HasMany
    {
        return $this->hasMany(FuelDocument::class, 'vehicle_id', 'vehicle_id');
    }

    public function getFuelIdentifierAttribute(): string
    {
        if (! empty($this->plate_number)) {
            return $this->plate_number;
        }

        if (! empty($this->engine_number)) {
            return $this->engine_number;
        }

        if (! empty($this->serial_number)) {
            return $this->serial_number;
        }

        if (! empty($this->body_number)) {
            return $this->body_number;
        }

        return $this->display_identifier;
    }

    public function isMachinery(): bool
    {
        return $this->fuel_service_category === 'Machinery'
            || $this->vehicle_type === 'floater';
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

    /**
     * Consistent display-only identifier used throughout the UI and documents.
     */
    public function getVehicleDisplayIdentifierAttribute(): string
    {
        if (! empty($this->plate_number)) {
            return $this->plate_number;
        }

        if (! empty($this->serial_number)) {
            return 'SN: '.$this->serial_number;
        }

        if (! empty($this->engine_number)) {
            return 'Engine: '.$this->engine_number;
        }

        return 'No identifier available';
    }

    public function getSerialOrEngineIdentifierAttribute(): string
    {
        if (! empty($this->chassis_number)) {
            return $this->chassis_number;
        }

        if (! empty($this->engine_number)) {
            return $this->engine_number;
        }

        return 'N/A';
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
