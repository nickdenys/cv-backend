<?php

namespace App\Models;

use App\Support\Frontend;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = ['title','bio','links'];
    protected $casts = ['links' => 'array'];

    protected static function booted(): void
    {
        static::updated(fn () => Frontend::deployAfterResponse());
    }
}
