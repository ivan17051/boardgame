<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Authenticatable
{
    protected $table = 'm_members';

    protected $fillable = ['nama', 'no_hp', 'tgl_lahir', 'gender'];

    protected $hidden = ['password', 'activation_hash', 'foto'];

    protected $casts = ['tgl_lahir' => 'date', 'activation_expires_at' => 'datetime'];

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }
}
