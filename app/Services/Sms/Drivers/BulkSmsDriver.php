<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Support\Facades\Http;

class BulkSmsDriver extends AbstractDriver
{
    public function key(): string { return 'bulksms'; }
    public function label(): string { return 'BulkSMS'; }

    public function configSchema(): array
    {
        return [
            'token_id' => ['label' => 'Token ID', 'type' => 'text'],
            'token_secret' => ['label' => 'Token Secret', 'type' => 'password'],
            'from' => ['label' => 'Sender', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['token_id']) || empty($s['token_secret'])) {
            return SmsResult::failed('bulksms: missing token_id/token_secret');
        }

        try {
            $res = Http::withBasicAuth($s['token_id'], $s['token_secret'])->asJson()->timeout(30)
                ->post('https://api.bulksms.com/v1/messages', array_filter([
                    'to' => $payload->to,
                    'body' => $payload->body,
                    'from' => $payload->from ?: ($s['from'] ?? null),
                ]));
        } catch (\Throwable $e) {
            return SmsResult::failed('bulksms: '.$e->getMessage());
        }

        if (! $res->successful()) {
            return SmsResult::failed('bulksms: '.($res->json('detail') ?? 'rejected'), $res->body());
        }

        return SmsResult::sent($res->json('0.id'), $res->json(), isset($s['cost']) ? (float) $s['cost'] : null);
    }
}
