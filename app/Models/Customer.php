<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Customer extends User
{
    protected static function booted(): void
    {
        static::addGlobalScope('customer', function (Builder $builder) {
            $builder->where('role', 'customer');
        });

        static::creating(function (User $user) {
            $user->role = 'customer';
        });
    }
}
