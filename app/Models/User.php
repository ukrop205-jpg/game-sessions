<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    protected $hidden = ['password', 'remember_token'];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
