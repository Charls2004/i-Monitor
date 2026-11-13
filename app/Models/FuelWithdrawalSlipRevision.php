<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelWithdrawalSlipRevision extends Model
{
    protected $primaryKey = 'revision_id';
    protected $fillable = ['fuel_withdrawal_slip_id', 'revision_number', 'edited_by', 'before_data', 'after_data'];
    protected $casts = ['before_data' => 'array', 'after_data' => 'array'];
}
