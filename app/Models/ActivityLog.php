<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'activity_id';

    protected $fillable = [
        'user_id',
        'action',
        'description',
    ];
}
