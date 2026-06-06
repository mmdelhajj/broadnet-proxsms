<?php

namespace App\Services\Payments\Drivers;

use App\Models\Invoice;
use App\Services\Payments\Contracts\PaymentDriver;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class FlutterwaveDriver implements PaymentDriver
{
    public function key(): string { return 'flutterwave'; }
    public function label(): string { return 'Flutterwave'; }

    public function configSchema(): array
    {
        return [
            'secret_key' => ['label' => 'Secret Key', 'type' => 'password'],
        ];
    }

    public function initiate(Invoice $invoice, array $settings, bool $testMode, string $returnUrl, string $cancelUrl): PaymentResult
    {
        if (empty($settings['secret_key'])) {
            return PaymentResult::fail('flutterwave: missing secret_key');
        }

        try {
            $res = Http::withToken($settings['secret_key'])->asJson()
                ->post('https://api.flutterwave.com/v3/payments', [
                    'tx_ref' => $invoice->number,
                    'amount' => number_format((float) $invoice->total, 2, '.', ''),
                    'currency' => $invoice->currency,
                    'redirect_url' => $returnUrl,
                    'customer' => ['email' => $invoice->user->email, 'name' => $invoice->user->name],
                ]);

            if ($res->json('status') !== 'success' || ! $res->json('data.link')) {
                return PaymentResult::fail('flutterwave: '.($res->json('message') ?? 'create failed'));
            }
            return PaymentResult::redirect($res->json('data.link'), $invoice->number);
        } catch (\Throwable $e) {
            return PaymentResult::fail('flutterwave: '.$e->getMessage());
        }
    }

    public function verify(Request $request, array $settings, bool $testMode, ?Invoice $invoice = null): ?array
    {
        $txId = $request->query('transaction_id');
        $status = $request->query('status');
        if (! $txId || empty($settings['secret_key'])) {
            return null;
        }
        if ($status !== 'successful' && $status !== 'completed') {
            return ['paid' => false, 'reference' => $txId];
        }

        try {
            $res = Http::withToken($settings['secret_key'])
                ->get("https://api.flutterwave.com/v3/transactions/{$txId}/verify");
            $ok = $res->json('status') === 'success'
                && $res->json('data.status') === 'successful'
                && $invoice
                && (float) $res->json('data.amount') >= (float) $invoice->total;
            return ['paid' => (bool) $ok, 'reference' => $txId];
        } catch (\Throwable) {
            return null;
        }
    }
}
