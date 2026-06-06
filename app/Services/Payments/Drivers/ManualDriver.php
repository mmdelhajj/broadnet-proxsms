<?php

namespace App\Services\Payments\Drivers;

use App\Models\Invoice;
use App\Services\Payments\Contracts\PaymentDriver;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;

/**
 * Offline / bank-transfer. The invoice stays pending until an admin marks it
 * paid; no automatic crediting happens here.
 */
class ManualDriver implements PaymentDriver
{
    public function key(): string { return 'manual'; }
    public function label(): string { return 'Manual / Offline'; }

    public function initiate(Invoice $invoice, array $settings, bool $testMode, string $returnUrl, string $cancelUrl): PaymentResult
    {
        return PaymentResult::pending();
    }

    public function verify(Request $request, array $settings, bool $testMode, ?Invoice $invoice = null): ?array
    {
        return null; // confirmed by an admin, not a callback
    }

    public function configSchema(): array
    {
        return ['instructions' => ['label' => 'Payment instructions', 'type' => 'textarea']];
    }
}
