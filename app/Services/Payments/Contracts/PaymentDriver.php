<?php

namespace App\Services\Payments\Contracts;

use App\Models\Invoice;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;

/**
 * Pluggable payment gateway. Mirrors the SMS driver pattern: implement this and
 * register the key in PaymentManager to add a provider.
 */
interface PaymentDriver
{
    public function key(): string;

    public function label(): string;

    /** Begin a payment for an invoice; return where to send the customer. */
    public function initiate(Invoice $invoice, array $settings, bool $testMode, string $returnUrl, string $cancelUrl): PaymentResult;

    /**
     * Confirm a payment from the provider's return/callback/webhook.
     * @return array{paid:bool, reference?:string}|null
     */
    public function verify(Request $request, array $settings, bool $testMode, ?Invoice $invoice = null): ?array;

    public function configSchema(): array;
}
