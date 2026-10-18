<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DefectItem extends Model
{
    use HasFactory;

    protected $table = 'defect_items';
    protected $primaryKey = 'defect_item_id';

    protected $fillable = [
        'defect_report_id',
        'quantity',
        'unit',
        'particulars',
        'estimated_cost',
        'remarks',
    ];

    protected $casts = [
        'quantity'       => 'integer',
        'estimated_cost' => 'decimal:2',
    ];

    public function defectReport(): BelongsTo
    {
        return $this->belongsTo(DefectReport::class, 'defect_report_id', 'defect_report_id');
    }
}
