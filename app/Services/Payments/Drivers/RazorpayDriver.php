<?php

namespace App\Services\Payments\Drivers;

use App\Models\Invoice;
use App\Services\Billing\TaxCalculator;
use App\Services\Payments\Contracts\PaymentDriver;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Uses Razorpay Payment Links so the flow is redirect-based and server-driven. */
class RazorpayDriver implements PaymentDriver
{
    public function key(): string { return 'razorpay'; }
    public function label(): string { return 'Razorpay'; }

    public function configSchema(): array
    {
        return [
            'key_id' => ['label' => 'Key ID', 'type' => 'text'],
            'key_secret' => ['label' => 'Key Secret', 'type' => 'password'],
        ];
    }

    public function initiate(Invoice $invoice, array $settings, bool $testMode, string $returnUrl, string $cancelUrl): PaymentResult
    {
        if (empty($settings['key_id']) || empty($settings['key_secret'])) {
            return PaymentResult::fail('razorpay: missing credentials');
        }

        try {
            // Charge exactly the server-computed total, in paise.
            $amount = app(TaxCalculator::class)->minorUnits((float) $invoice->total);

            $res = Http::withBasicAuth($settings['key_id'], $settings['key_secret'])
                ->asJson()->post('https://api.razorpay.com/v1/payment_links', [
                    'amount' => $amount,
                    'currency' => $invoice->currency,
                    'description' => $invoice->description ?: $invoice->number,
                    'reference_id' => $invoice->number,
                    'callback_url' => $returnUrl,
                    'callback_method' => 'get',
                ]);

            if (! $res->successful() || ! $res->json('short_url')) {
                return PaymentResult::fail('razorpay: '.($res->json('error.description') ?? 'create failed'));
            }
            return PaymentResult::redirect($res->json('short_url'), $res->json('id'));
        } catch (\Throwable $e) {
            return PaymentResult::fail('razorpay: '.$e->getMessage());
        }
    }

    public function verify(Request $request, array $settings, bool $testMode, ?Invoice $invoice = null): ?array
    {
        // Razorpay appends razorpay_payment_link_status + signature on callback.
        $status = $request->query('razorpay_payment_link_status');
        $ref = $request->query('razorpay_payment_link_reference_id');
        if (! $status) {
            return null;
        }
        return ['paid' => $status === 'paid', 'reference' => $request->query('razorpay_payment_id', $ref)];
    }
}
