<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddonIncome extends Model
{
    protected $table = 'addons_income';
    protected $fillable = ['reservation_id', 'name', 'amount'];
    protected $casts = ['amount' => 'decimal:2'];
}
