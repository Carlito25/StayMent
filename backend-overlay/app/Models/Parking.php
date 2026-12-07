<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Parking extends Model
{
    use SoftDeletes;

    protected $table = 'parking';
    protected $fillable = ['reservation_id', 'driver_name', 'vehicle_model', 'plate_number', 'color', 'cp_number'];

    public function parking()
    {
        return $this->hasMany(Parking::class);
    }
}
