<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FixExpense extends Model
{
    use SoftDeletes;

    public const FREQUENCIES = ['weekly', 'bi_weekly', 'monthly', 'quarterly', 'yearly'];

    protected $table = 'fix_expenses';
    protected $fillable = ['name', 'amount', 'notes', 'frequency'];
    protected $casts = ['amount' => 'decimal:2'];
}
