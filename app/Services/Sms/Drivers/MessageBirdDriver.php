<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Support\Facades\Http;

class MessageBirdDriver extends AbstractDriver
{
    public function key(): string { return 'messagebird'; }
    public function label(): string { return 'MessageBird / Bird'; }

    public function configSchema(): array
    {
        return [
            'access_key' => ['label' => 'Access Key', 'type' => 'password'],
            'from' => ['label' => 'Originator', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['access_key'])) {
            return SmsResult::failed('messagebird: missing access_key');
        }

        try {
            $res = Http::withHeaders(['Authorization' => 'AccessKey '.$s['access_key']])
                ->asJson()->timeout(30)->post('https://rest.messagebird.com/messages', [
                    'originator' => $payload->from ?: ($s['from'] ?? 'SMS'),
                    'recipients' => [ltrim($payload->to, '+')],
                    'body' => $payload->body,
                ]);
        } catch (\Throwable $e) {
            return SmsResult::failed('messagebird: '.$e->getMessage());
        }

        if (! $res->successful()) {
            return SmsResult::failed('messagebird: '.($res->json('errors.0.description') ?? 'rejected'), $res->body());
        }

        return SmsResult::sent($res->json('id'), $res->json(), isset($s['cost']) ? (float) $s['cost'] : null);
    }
}
