<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    protected $table = 'incomes';

    protected $fillable = ['income_date', 'name', 'amount', 'notes', 'reference_no'];

    protected $casts = [
        'income_date' => 'date:Y-m-d',
        'amount' => 'decimal:2',
    ];
}