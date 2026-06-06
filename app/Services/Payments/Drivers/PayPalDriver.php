<?php

namespace App\Services\Payments\Drivers;

use App\Models\Invoice;
use App\Services\Payments\Contracts\PaymentDriver;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PayPalDriver implements PaymentDriver
{
    public function key(): string { return 'paypal'; }
    public function label(): string { return 'PayPal'; }

    public function configSchema(): array
    {
        return [
            'client_id' => ['label' => 'Client ID', 'type' => 'text'],
            'secret' => ['label' => 'Secret', 'type' => 'password'],
        ];
    }

    private function base(bool $testMode): string
    {
        return $testMode ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    private function token(array $s, bool $testMode): ?string
    {
        try {
            $res = Http::asForm()->withBasicAuth($s['client_id'], $s['secret'])
                ->post($this->base($testMode).'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
            return $res->json('access_token');
        } catch (\Throwable) {
            return null;
        }
    }

    public function initiate(Invoice $invoice, array $settings, bool $testMode, string $returnUrl, string $cancelUrl): PaymentResult
    {
        if (empty($settings['client_id']) || empty($settings['secret'])) {
            return PaymentResult::fail('paypal: missing credentials');
        }
        $token = $this->token($settings, $testMode);
        if (! $token) {
            return PaymentResult::fail('paypal: auth failed');
        }

        try {
            $res = Http::withToken($token)->post($this->base($testMode).'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $invoice->number,
                    'amount' => [
                        'currency_code' => $invoice->currency,
                        'value' => number_format((float) $invoice->total, 2, '.', ''),
                    ],
                ]],
                'application_context' => ['return_url' => $returnUrl, 'cancel_url' => $cancelUrl],
            ]);

            $approve = collect($res->json('links', []))->firstWhere('rel', 'approve')['href'] ?? null;
            if (! $approve) {
                return PaymentResult::fail('paypal: no approval link');
            }
            return PaymentResult::redirect($approve, $res->json('id'));
        } catch (\Throwable $e) {
            return PaymentResult::fail('paypal: '.$e->getMessage());
        }
    }

    public function verify(Request $request, array $settings, bool $testMode, ?Invoice $invoice = null): ?array
    {
        $orderId = $request->query('token'); // PayPal returns ?token=ORDERID
        if (! $orderId || empty($settings['client_id'])) {
            return null;
        }
        $token = $this->token($settings, $testMode);
        if (! $token) {
            return null;
        }

        try {
            $res = Http::withToken($token)->post($this->base($testMode)."/v2/checkout/orders/{$orderId}/capture");
            return ['paid' => ($res->json('status') === 'COMPLETED'), 'reference' => $orderId];
        } catch (\Throwable) {
            return null;
        }
    }
}
