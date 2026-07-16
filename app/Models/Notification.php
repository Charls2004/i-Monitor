<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Vehicle;

class Notification extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'notification_id';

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

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }
}
