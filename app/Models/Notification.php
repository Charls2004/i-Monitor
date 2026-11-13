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
        'data',
        'event_key',
        'is_read',
        'expiry_type',
        'due_date',
        'sent_at',
        'defect_report_id',
        'fuel_withdrawal_slip_id',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'data' => 'array',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id');
    }

    public function defectReport()
    {
        return $this->belongsTo(DefectReport::class, 'defect_report_id', 'defect_report_id');
    }

    public function withdrawalSlip()
    {
        return $this->belongsTo(FuelWithdrawalSlip::class, 'fuel_withdrawal_slip_id', 'fuel_withdrawal_slip_id');
    }

}
