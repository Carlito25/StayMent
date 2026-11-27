<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/** Business owners / admins only. Guests never have an account. */
class User extends Authenticatable
{
    use HasApiTokens, SoftDeletes;

    protected $fillable = ['first_name', 'last_name', 'username', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
