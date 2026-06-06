<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name', 'description', 'price', 'billing_cycle', 'included_credits',
        'speed_limit', 'sender_id_limit', 'features', 'allowed_sms_types',
        'is_popular', 'no_expiry', 'is_active', 'dlt_required',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'included_credits' => 'decimal:4',
        'features' => 'array',
        'allowed_sms_types' => 'array',
        'is_popular' => 'boolean',
        'no_expiry' => 'boolean',
        'is_active' => 'boolean',
        'dlt_required' => 'boolean',
    ];

    public function allowsType(string $type): bool
    {
        $types = $this->allowed_sms_types ?: ['plain'];
        return in_array($type, $types, true);
    }
}
