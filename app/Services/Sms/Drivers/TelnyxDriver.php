<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use App\Services\Sms\StatusMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TelnyxDriver extends AbstractDriver
{
    public function key(): string { return 'telnyx'; }
    public function label(): string { return 'Telnyx'; }

    public function configSchema(): array
    {
        return [
            'api_key' => ['label' => 'API Key', 'type' => 'password'],
            'from' => ['label' => 'From number / Messaging Profile', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['api_key'])) {
            return SmsResult::failed('telnyx: missing api_key');
        }

        try {
            $res = Http::withToken($s['api_key'])->asJson()->timeout(30)
                ->post('https://api.telnyx.com/v2/messages', [
                    'from' => $payload->from ?: ($s['from'] ?? ''),
                    'to' => $payload->to,
                    'text' => $payload->body,
                    'media_urls' => $payload->mediaUrl ? [$payload->mediaUrl] : null,
                ]);
        } catch (\Throwable $e) {
            return SmsResult::failed('telnyx: '.$e->getMessage());
        }

        if (! $res->successful()) {
            return SmsResult::failed('telnyx: '.($res->json('errors.0.detail') ?? 'rejected'), $res->body());
        }

        return new SmsResult(true, StatusMapper::map($res->json('data.to.0.status') ?? 'sent'),
            $res->json('data.id'), null, isset($s['cost']) ? (float) $s['cost'] : null, $res->json());
    }

    public function parseInbound(Request $request): ?array
    {
        $data = $request->input('data.payload', []);
        $type = $request->input('data.event_type');
        if (str_contains((string) $type, 'message.received')) {
            return ['kind' => 'inbound', 'from' => $data['from']['phone_number'] ?? null,
                'to' => $data['to'][0]['phone_number'] ?? null, 'body' => $data['text'] ?? null];
        }
        if (! empty($data['id'])) {
            return ['kind' => 'status', 'provider_message_id' => $data['id'],
                'status' => StatusMapper::map($data['to'][0]['status'] ?? null)];
        }
        return null;
    }
}
