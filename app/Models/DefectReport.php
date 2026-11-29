<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DefectReport extends Model
{
    protected $primaryKey = 'defect_report_id';

    protected $fillable = [
        'vehicle_id',
        'reported_by',
        'created_by',
        'created_by_role',
        'is_on_behalf',
        'department',
        'description',
        'additional_notes',
        'severity',
        'evidence_image_path',
        'defect_date',
        'department_head_name',
        'status',
        'feedback',
        'declined_by',
        'declined_by_role',
        'declined_at',
        'resubmitted_at',
        'revision_count',
        'dept_head_approved_at',
        'approved_by',
        'signed_confirmed_by',
        'signed_confirmed_at',
        'maintenance_id',
        'retracted_by',
        'retracted_at',
        'is_archived',
    ];

    protected $casts = [
        'defect_date'          => 'date',
        'signed_confirmed_at'  => 'datetime',
        'dept_head_approved_at'=> 'datetime',
        'retracted_at'         => 'datetime',
        'declined_at'          => 'datetime',
        'resubmitted_at'       => 'datetime',
        'revision_count'       => 'integer',
        'is_archived'          => 'boolean',
        'is_on_behalf'         => 'boolean',
    ];

    protected $table = 'vehicle_defect_reports';

    public function setSeverityAttribute(string $severity): void
    {
        $this->attributes['severity'] = strtolower($severity) === 'high' ? 'critical' : $severity;
    }

    /* ─── Relationships ─────────────────────────────── */

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by', 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_confirmed_by', 'user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
    }

    public function declinedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declined_by', 'user_id');
    }

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class, 'maintenance_id', 'maintenance_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DefectItem::class, 'defect_report_id', 'defect_report_id');
    }

    /* ─── Status Helpers ─────────────────────────────── */

    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isAwaitingSignature(): bool
    {
        return $this->status === 'awaiting_signature';
    }

    public function isMaintenanceCreated(): bool
    {
        return $this->status === 'maintenance_created';
    }

    public function isRetracted(): bool
    {
        return $this->status === 'retracted';
    }

    public function isDeclined(): bool
    {
        return $this->status === 'rejected';
    }

    public function isArchivable(): bool
    {
        return in_array($this->status, ['maintenance_created', 'retracted'], true)
            && ! $this->is_archived;
    }

    public function canBeArchivedBy(User $user): bool
    {
        if (! $this->isArchivable()) {
            return false;
        }

        if ($user->hasRole('driver')) {
            return (int) $this->reported_by === (int) $user->user_id;
        }

        if ($user->hasRole('department_head')) {
            return $this->department === $user->department
                || $this->reporter?->department === $user->department;
        }

        return false;
    }

    public function canBeRestoredBy(User $user): bool
    {
        if (! $this->is_archived) {
            return false;
        }

        if ($user->hasRole('driver')) {
            return (int) $this->reported_by === (int) $user->user_id;
        }

        if ($user->hasRole('department_head')) {
            return $this->department === $user->department
                || $this->reporter?->department === $user->department;
        }

        return false;
    }

    public function isRevised(): bool
    {
        return $this->resubmitted_at !== null;
    }

    /** Report can be edited before the applicable approval boundary. */
    public function isEditableBy(User $user): bool
    {
        if ($user->hasRole('driver')) {
            return ($this->isPendingApproval() || $this->isDeclined())
                && (int) $this->reported_by === (int) $user->user_id;
        }

        if ($user->hasRole('department_head')) {
            $editableStatus = $this->isPendingApproval()
                || $this->isDeclined()
                || $this->isAwaitingSignature();

            return $editableStatus
                && ($this->department === $user->department
                    || ($this->reporter && $this->reporter->department === $user->department));
        }

        return false;
    }

    /* ─── Reference Number ───────────────────────────── */

    public function getRefNumberAttribute(): string
    {
        return 'MRF-' . str_pad($this->defect_report_id, 4, '0', STR_PAD_LEFT);
    }

    /* ─── Severity Label ─────────────────────────────── */

    public function getSeverityLabelAttribute(): string
    {
        $sev = strtolower($this->severity ?? 'low');
        return match ($sev) {
            'high', 'critical' => 'Critical',
            'major', 'moderate', 'medium' => 'Medium',
            'minor', 'low'      => 'Low',
            default             => ucfirst($sev),
        };
    }
}
