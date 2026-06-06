<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class EmailTemplate extends Model
{
    protected $fillable = ['key', 'name', 'subject', 'body', 'enabled'];

    protected $casts = ['enabled' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn ($t) => Cache::forget("email_template.{$t->key}"));
    }

    public static function byKey(string $key): ?self
    {
        return Cache::rememberForever("email_template.{$key}",
            fn () => static::query()->where('key', $key)->where('enabled', true)->first());
    }

    /** Render subject+body with {placeholder} replacement. */
    public function render(array $data): array
    {
        $replace = fn ($text) => preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/',
            fn ($m) => array_key_exists($m[1], $data) ? (string) $data[$m[1]] : $m[0], $text);

        return ['subject' => $replace($this->subject), 'body' => $replace($this->body)];
    }
}
