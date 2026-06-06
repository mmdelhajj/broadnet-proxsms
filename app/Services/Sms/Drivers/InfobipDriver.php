<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use App\Services\Sms\StatusMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class InfobipDriver extends AbstractDriver
{
    public function key(): string { return 'infobip'; }
    public function label(): string { return 'Infobip'; }

    public function configSchema(): array
    {
        return [
            'base_url' => ['label' => 'Base URL (e.g. xxxxx.api.infobip.com)', 'type' => 'text'],
            'api_key' => ['label' => 'API Key', 'type' => 'password'],
            'from' => ['label' => 'Default Sender', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['base_url']) || empty($s['api_key'])) {
            return SmsResult::failed('infobip: missing base_url/api_key');
        }

        $url = rtrim($s['base_url'], '/').'/sms/2/text/advanced';
        if (! str_starts_with($url, 'http')) {
            $url = 'https://'.$url;
        }

        try {
            $res = Http::withHeaders([
                'Authorization' => 'App '.$s['api_key'],
                'Accept' => 'application/json',
            ])->asJson()->timeout(30)->post($url, [
                'messages' => [[
                    'from' => $payload->from ?: ($s['from'] ?? 'SMS'),
                    'destinations' => [['to' => ltrim($payload->to, '+')]],
                    'text' => $payload->body,
                ]],
            ]);
        } catch (\Throwable $e) {
            return SmsResult::failed('infobip: '.$e->getMessage());
        }

        $m = $res->json('messages.0') ?? [];
        if (! $res->successful() || empty($m)) {
            return SmsResult::failed('infobip: rejected', $res->body());
        }

        return new SmsResult(true, StatusMapper::map($m['status']['groupName'] ?? 'sent'),
            $m['messageId'] ?? null, null, isset($s['cost']) ? (float) $s['cost'] : null, $res->json());
    }

    public function parseInbound(Request $request): ?array
    {
        $r = $request->input('results.0', $request->all());
        if (! empty($r['messageId']) && ! empty($r['status'])) {
            return ['kind' => 'status', 'provider_message_id' => $r['messageId'],
                'status' => StatusMapper::map($r['status']['groupName'] ?? null)];
        }
        return null;
    }
}
