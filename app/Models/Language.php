<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $fillable = ['name', 'code', 'flag', 'is_default', 'is_active', 'rtl'];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'rtl' => 'boolean',
    ];

    public static function active()
    {
        return static::where('is_active', true)->orderByDesc('is_default')->get();
    }
}
