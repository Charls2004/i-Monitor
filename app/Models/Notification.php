<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'vehicle_id',
        'title',
        'message',
        'is_read',
        'expiry_type',
        'due_date',
        'sent_at',
    ];
}
