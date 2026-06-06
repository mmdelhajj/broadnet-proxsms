<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Support\Facades\Http;

class ClickatellDriver extends AbstractDriver
{
    public function key(): string { return 'clickatell'; }
    public function label(): string { return 'Clickatell'; }

    public function configSchema(): array
    {
        return [
            'api_key' => ['label' => 'API Key', 'type' => 'password'],
            'from' => ['label' => 'From (optional)', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['api_key'])) {
            return SmsResult::failed('clickatell: missing api_key');
        }

        try {
            $res = Http::withHeaders([
                'Authorization' => $s['api_key'],
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://platform.clickatell.com/messages', [
                'messages' => [array_filter([
                    'channel' => 'sms',
                    'to' => ltrim($payload->to, '+'),
                    'from' => $payload->from ?: ($s['from'] ?? null),
                    'content' => $payload->body,
                ])],
            ]);
        } catch (\Throwable $e) {
            return SmsResult::failed('clickatell: '.$e->getMessage());
        }

        $m = $res->json('messages.0') ?? [];
        if (! $res->successful() || ($m['accepted'] ?? false) === false) {
            return SmsResult::failed('clickatell: '.($m['error']['description'] ?? 'rejected'), $res->body());
        }

        return SmsResult::sent($m['apiMessageId'] ?? null, $res->json(),
            isset($s['cost']) ? (float) $s['cost'] : null);
    }
}
