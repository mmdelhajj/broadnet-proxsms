<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $fillable = ['name', 'driver', 'settings', 'is_active', 'test_mode', 'sort'];

    protected $casts = [
        'settings' => 'encrypted:array', // credentials encrypted at rest
        'is_active' => 'boolean',
        'test_mode' => 'boolean',
    ];

    public function setting(string $key, $default = null)
    {
        return ($this->settings ?? [])[$key] ?? $default;
    }
}
