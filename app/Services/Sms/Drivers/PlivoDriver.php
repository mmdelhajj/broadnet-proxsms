<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PlivoDriver extends AbstractDriver
{
    public function key(): string { return 'plivo'; }
    public function label(): string { return 'Plivo'; }

    public function configSchema(): array
    {
        return [
            'auth_id' => ['label' => 'Auth ID', 'type' => 'text'],
            'auth_token' => ['label' => 'Auth Token', 'type' => 'password'],
            'from' => ['label' => 'Default Source Number', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['auth_id']) || empty($s['auth_token'])) {
            return SmsResult::failed('plivo: missing auth_id/auth_token');
        }

        $url = "https://api.plivo.com/v1/Account/{$s['auth_id']}/Message/";
        try {
            $res = Http::withBasicAuth($s['auth_id'], $s['auth_token'])->asJson()->timeout(30)->post($url, [
                'src' => $payload->from ?: ($s['from'] ?? ''),
                'dst' => $payload->to,
                'text' => $payload->body,
            ]);
        } catch (\Throwable $e) {
            return SmsResult::failed('plivo: '.$e->getMessage());
        }

        if (! $res->successful()) {
            return SmsResult::failed('plivo: '.($res->json('error') ?? 'rejected'), $res->body());
        }

        return SmsResult::sent($res->json('message_uuid.0'), $res->json(),
            isset($s['cost']) ? (float) $s['cost'] : null);
    }

    public function parseInbound(Request $request): ?array
    {
        if ($request->filled('MessageUUID') && $request->filled('Status')) {
            return ['kind' => 'status', 'provider_message_id' => $request->input('MessageUUID'),
                'status' => \App\Services\Sms\StatusMapper::map($request->input('Status'))];
        }
        if ($request->filled('Text') && $request->filled('From')) {
            return ['kind' => 'inbound', 'from' => $request->input('From'),
                'to' => $request->input('To'), 'body' => $request->input('Text')];
        }
        return null;
    }
}
