<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'document_id';

    protected $fillable = [
        'maintenance_id',
        'vehicle_id',
        'document_type',
        'file_path',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class, 'maintenance_id', 'maintenance_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path
            ? route('private-documents.show', $this)
            : null;
    }

    public function getLabelAttribute(): string
    {
        return match ($this->document_type) {
            'or_document' => 'Official Receipt (OR)',
            'cr_document' => 'Certificate of Registration (CR)',
            'lto_document' => 'LTO Document',
            'insurance_document' => 'Insurance Document',
            'request_form' => 'Maintenance Request Form',
            'approved_receipt' => 'Maintenance Receipt',
            default => ucfirst(str_replace('_', ' ', $this->document_type)),
        };
    }
}
