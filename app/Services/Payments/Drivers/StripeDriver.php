<?php

namespace App\Services\Payments\Drivers;

use App\Models\Invoice;
use App\Services\Billing\TaxCalculator;
use App\Services\Payments\Contracts\PaymentDriver;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Stripe\StripeClient;

class StripeDriver implements PaymentDriver
{
    public function key(): string { return 'stripe'; }
    public function label(): string { return 'Stripe'; }

    public function configSchema(): array
    {
        return [
            'secret_key' => ['label' => 'Secret Key', 'type' => 'password'],
            'webhook_secret' => ['label' => 'Webhook Secret (optional)', 'type' => 'password'],
        ];
    }

    public function initiate(Invoice $invoice, array $settings, bool $testMode, string $returnUrl, string $cancelUrl): PaymentResult
    {
        if (empty($settings['secret_key'])) {
            return PaymentResult::fail('stripe: missing secret_key');
        }

        try {
            $stripe = new StripeClient($settings['secret_key']);
            // Charge EXACTLY the server-computed invoice total in minor units.
            $amount = app(TaxCalculator::class)->minorUnits((float) $invoice->total);

            $session = $stripe->checkout->sessions->create([
                'mode' => 'payment',
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower($invoice->currency),
                        'unit_amount' => $amount,
                        'product_data' => ['name' => $invoice->description ?: $invoice->number],
                    ],
                ]],
                'success_url' => $returnUrl.'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl,
                'client_reference_id' => $invoice->number,
                'metadata' => ['invoice' => $invoice->number],
            ]);

            return PaymentResult::redirect($session->url, $session->id);
        } catch (\Throwable $e) {
            return PaymentResult::fail('stripe: '.$e->getMessage());
        }
    }

    public function verify(Request $request, array $settings, bool $testMode, ?Invoice $invoice = null): ?array
    {
        if (empty($settings['secret_key']) || ! $request->filled('session_id')) {
            return null;
        }

        try {
            $stripe = new StripeClient($settings['secret_key']);
            $session = $stripe->checkout->sessions->retrieve($request->query('session_id'));
            return [
                'paid' => ($session->payment_status ?? null) === 'paid',
                'reference' => $session->id,
            ];
        } catch (\Throwable) {
            return null;
        }
    }
}
