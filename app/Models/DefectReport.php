<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DefectReport extends Model
{
    protected $primaryKey = 'defect_report_id';

    protected $fillable = [
        'vehicle_id',
        'reported_by',
        'description',
        'severity',
        'defect_date',
        'department_head_name',
        'status',
        'feedback',
        'dept_head_approved_at',
        'approved_by',
        'signed_confirmed_by',
        'signed_confirmed_at',
        'maintenance_id',
        'is_archived',
    ];

    protected $casts = [
        'defect_date'          => 'date',
        'signed_confirmed_at'  => 'datetime',
        'dept_head_approved_at'=> 'datetime',
        'is_archived'          => 'boolean',
    ];

    protected $table = 'vehicle_defect_reports';

    /* ─── Relationships ─────────────────────────────── */

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by', 'user_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_confirmed_by', 'user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
    }

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class, 'maintenance_id', 'maintenance_id');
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

    public function isSignatureReceived(): bool
    {
        return $this->status === 'signature_received';
    }

    public function isMaintenanceCreated(): bool
    {
        return $this->status === 'maintenance_created';
    }

    /** Report can be edited/rejected only by the driver while pending approval */
    public function isEditableBy(User $user): bool
    {
        return $this->isPendingApproval()
            && $this->reported_by === $user->user_id;
    }

    /* ─── Reference Number ───────────────────────────── */

    public function getRefNumberAttribute(): string
    {
        return 'MRF-' . str_pad($this->defect_report_id, 4, '0', STR_PAD_LEFT);
    }

    /* ─── Severity Label ─────────────────────────────── */

    public function getSeverityLabelAttribute(): string
    {
        return match ($this->severity) {
            'minor'    => 'Minor',
            'moderate' => 'Moderate',
            'critical' => 'Critical',
            default    => ucfirst($this->severity),
        };
    }
}
