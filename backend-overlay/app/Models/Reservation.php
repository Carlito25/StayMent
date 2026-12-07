<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use SoftDeletes;

    public const STATUSES = ['pending', 'on-going', 'completed', 'cancelled', 'no_show'];
    public const PAYMENT_TYPES = ['downpayment', 'downpayment + security_deposit'];

    protected $fillable = [
        'first_name', 'last_name', 'email', 'rate_id', 'datetime_of_check_in',
        'datetime_of_check_out', 'number_of_pax', 'pool_access_count', 'parking_count',
        'payment_type_made', 'total_amount_paid', 'facebook_link', 'contact_number',
        'with_surprise_package', 'is_sd_paid', 'is_gaf_complete', 'is_passcode_complete', 'status',
        'approved_at',
    ];

    protected $casts = [
        'datetime_of_check_in' => 'datetime',
        'datetime_of_check_out' => 'datetime',
        'number_of_pax' => 'integer',
        'total_amount_paid' => 'decimal:2',
        'with_surprise_package' => 'boolean',
        'is_sd_paid' => 'boolean',
        'is_gaf_complete' => 'boolean',
        'is_passcode_complete' => 'boolean',
    ];

    public function rate(): BelongsTo { return $this->belongsTo(Rate::class); }
    public function guests(): HasMany { return $this->hasMany(ReservationGuest::class); }
    public function addons(): HasMany { return $this->hasMany(AddonIncome::class); }

    public function parking()
    {
        return $this->hasMany(Parking::class);
    }
}
