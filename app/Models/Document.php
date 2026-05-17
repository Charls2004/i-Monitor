<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = [
        'maintenance_id',
        'vehicle_id',
        'document_type',
        'file_path',
    ];
}
