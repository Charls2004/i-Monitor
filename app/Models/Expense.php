<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'vehicle_id',
        'category',
        'amount',
        'expense_date',
        'remarks',
    ];
}
