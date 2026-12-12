<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Authenticatable
{
    protected $table = 'm_members';

    protected $fillable = ['nama', 'no_hp', 'tgl_lahir', 'gender'];

    protected $hidden = ['password', 'activation_hash', 'foto', 'score_code_hash', 'score_code_expires_at'];

    protected $casts = ['tgl_lahir' => 'date', 'activation_expires_at' => 'datetime'];

    public function passwordVersion(): string
    {
        return hash('sha256', (string) $this->getAuthPassword());
    }

    public function scoreCodeHash(string $code): string
    {
        return hash_hmac('sha256', $this->id.'|'.$this->passwordVersion().'|'.$code, config('app.key'));
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }
}
