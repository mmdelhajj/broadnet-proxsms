<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'number', 'user_id', 'description', 'subtotal', 'tax_percent', 'tax',
        'total', 'currency', 'credit_amount', 'status', 'gateway',
        'gateway_reference', 'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'credit_amount' => 'decimal:4',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public static function generateNumber(): string
    {
        return 'INV-'.now()->format('Ym').'-'.str_pad((string) (self::max('id') + 1), 5, '0', STR_PAD_LEFT);
    }
}
