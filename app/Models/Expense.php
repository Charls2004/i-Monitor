<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'expense_id';

    protected $fillable = [
        'vehicle_id',
        'category',
        'amount',
        'expense_date',
        'remarks',
    ];
}
