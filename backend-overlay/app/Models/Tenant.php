<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/** A row in the landlord `business_name` table. */
class Tenant extends Model
{
    use SoftDeletes;

    protected $connection = 'landlord';
    protected $table = 'business_name';

    protected $fillable = [
        'business_name', 'slug', 'logo', 'conn_name', 'icon',
        'background_image', 'host_name', 'org_key',
    ];

    // Never expose internals through the public API.
    protected $hidden = ['conn_name', 'org_key', 'deleted_at'];

    protected static function booted(): void
    {
        static::creating(function (Tenant $t) {
            // Random, not derived from the business name.
            $t->org_key ??= Str::random(40);
        });
    }
}
