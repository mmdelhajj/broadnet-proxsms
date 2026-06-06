<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Translation extends Model
{
    protected $fillable = ['locale', 'key', 'value'];

    protected static function booted(): void
    {
        static::saved(fn ($t) => Cache::forget("translations.{$t->locale}"));
        static::deleted(fn ($t) => Cache::forget("translations.{$t->locale}"));
    }

    /** key => value map for a locale (cached). */
    public static function forLocale(string $locale): array
    {
        return Cache::rememberForever("translations.{$locale}", fn () =>
            static::where('locale', $locale)->pluck('value', 'key')->all());
    }
}
