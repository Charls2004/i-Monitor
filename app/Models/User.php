<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('department')) {
                $departmentName = trim((string) $user->department);

                if ($departmentName === '') {
                    $user->department = null;
                    $user->department_id = null;

                    return;
                }

                $department = Department::firstOrCreate(
                    ['name' => $departmentName],
                    ['is_active' => true],
                );
                $user->department_id = $department->department_id;
                $user->department = $department->name;

                return;
            }

            if ($user->department_id) {
                $name = Department::whereKey($user->department_id)->value('name');
                if ($name) $user->department = $name;
            } elseif (filled($user->department)) {
                $department = Department::firstOrCreate(
                    ['name' => trim($user->department)],
                    ['is_active' => true],
                );
                $user->department_id = $department->department_id;
                $user->department = $department->name;
            }
        });
    }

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
        'department_id',
        'secondary_role',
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
        'previous_password',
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

    public function departmentRecord(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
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

    // ── Active-role helpers ───────────────────────────────────────────────────

    /**
     * Return the currently active role for this account.
     *
     * For single-role accounts the session key is never set, so this falls
     * back to the stored role column — identical behaviour to before.
     * For dual-role accounts the session stores whichever role is active.
     */
    public function currentRole(): string
    {
        $sessionRole = session('active_role');

        // Only honour the session value if it is actually one of this user's
        // roles, to guard against stale sessions after a data change.
        if ($sessionRole && in_array($sessionRole, $this->availableRoles(), true)) {
            return $sessionRole;
        }

        return $this->role ?? 'staff1';
    }

    /**
     * Return every role this account holds.
     *
     * Single-role accounts return a one-item array.
     * Dual-role accounts return both: ['admin', 'department_head'] or the reverse.
     */
    public function availableRoles(): array
    {
        $roles = [$this->role];

        if ($this->secondary_role) {
            $roles[] = $this->secondary_role;
        }

        return $roles;
    }

    /**
     * Return true only when the account holds BOTH the admin and
     * department_head roles, making the role switch available.
     */
    public function canSwitchRole(): bool
    {
        return $this->secondary_role !== null
            && (
                ($this->role === 'admin'            && $this->secondary_role === 'department_head')
                || ($this->role === 'department_head' && $this->secondary_role === 'admin')
            );
    }

    // ── Permission checks (route through currentRole) ─────────────────────────

    /**
     * Check if the user has one of the given roles.
     *
     * Uses the session-based active role so that dual-role accounts are
     * constrained to whichever role they are currently acting as.
     *
     * @param array<int, string> $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->currentRole(), $roles, true);
    }

    /**
     * Check if the user has the given role.
     *
     * Uses the session-based active role (see hasAnyRole).
     */
    public function hasRole(string $role): bool
    {
        return $this->currentRole() === $role;
    }

    public function isDepartmentHead(): bool
    {
        return $this->currentRole() === 'department_head';
    }
}
