<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MahjongRuleset extends Model
{
    protected $fillable = ['title', 'guide', 'published', 'points', 'ron_multiplier', 'tsumo_multiplier'];

    protected $casts = ['published' => 'boolean', 'points' => 'array'];
}
