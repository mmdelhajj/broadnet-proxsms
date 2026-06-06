<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'is_encrypted'];

    protected $casts = ['is_encrypted' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('settings.all'));
        static::deleted(fn () => Cache::forget('settings.all'));
    }

    /** All settings as a flat key => value map (decrypted), cached. */
    public static function allSettings(): array
    {
        return Cache::rememberForever('settings.all', function () {
            return static::all()->mapWithKeys(function (Setting $s) {
                $value = $s->value;
                if ($s->is_encrypted && ! is_null($value)) {
                    try {
                        $value = Crypt::decryptString($value);
                    } catch (\Throwable) {
                        $value = null;
                    }
                }
                return [$s->key => $value];
            })->all();
        });
    }

    public static function get(string $key, $default = null)
    {
        return static::allSettings()[$key] ?? $default;
    }

    public static function set(string $key, $value, string $group = 'general', bool $encrypt = false): void
    {
        static::updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $encrypt && ! is_null($value) ? Crypt::encryptString((string) $value) : $value,
                'is_encrypted' => $encrypt,
            ]
        );
    }
}
