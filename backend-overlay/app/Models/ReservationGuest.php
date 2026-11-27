<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationGuest extends Model
{
    public $timestamps = false;
    protected $fillable = ['reservation_id', 'guest_name'];
}
