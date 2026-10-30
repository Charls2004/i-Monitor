<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'user_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department',
        'must_change_password',
        'is_active',
        'temporary_password_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'temporary_password_expires_at' => 'datetime',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            set: function (string $value): string {
                $normalizedName = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

                return mb_strtoupper($normalizedName, 'UTF-8');
            },
        );
    }

    public function managedFuelAssets(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'fuel_staff_assets', 'user_id', 'vehicle_id', 'user_id', 'vehicle_id')
            ->withTimestamps()
            ->withPivot(['fuel_staff_asset_id', 'assigned_by_user_id']);
    }

    public function fuelStaffAssetAssignments(): HasMany
    {
        return $this->hasMany(FuelStaffAsset::class, 'user_id', 'user_id');
    }

    public function fuelRecords(): HasMany
    {
        return $this->hasMany(FuelRecord::class, 'user_id', 'user_id');
    }

    public function fuelDocuments(): HasMany
    {
        return $this->hasMany(FuelDocument::class, 'user_id', 'user_id');
    }

    public function driverVehicleAssignments(): HasMany
    {
        return $this->hasMany(DriverVehicleAssignment::class, 'user_id', 'user_id');
    }

    public function assignedVehicles(): BelongsToMany
    {
        return $this->belongsToMany(
            Vehicle::class,
            'driver_vehicle_assignments',
            'user_id',
            'vehicle_id',
            'user_id',
            'vehicle_id'
        )->withTimestamps();
    }

    public function defectReports(): HasMany
    {
        return $this->hasMany(DefectReport::class, 'reported_by', 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id', 'user_id');
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(UserAgreement::class, 'user_id', 'user_id');
    }

    /**
     * Check if the user has one of the given roles.
     *
     * @param array<int, string> $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Check if the user has the given role.
     *
     * @param string $role
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isDepartmentHead(): bool
    {
        return $this->role === 'department_head';
    }
}
