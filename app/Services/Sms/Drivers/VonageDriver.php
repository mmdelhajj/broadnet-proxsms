<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use App\Services\Sms\StatusMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class VonageDriver extends AbstractDriver
{
    public function key(): string { return 'vonage'; }
    public function label(): string { return 'Vonage / Nexmo'; }

    public function configSchema(): array
    {
        return [
            'api_key' => ['label' => 'API Key', 'type' => 'text'],
            'api_secret' => ['label' => 'API Secret', 'type' => 'password'],
            'from' => ['label' => 'Default From', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['api_key']) || empty($s['api_secret'])) {
            return SmsResult::failed('vonage: missing api_key/api_secret');
        }

        try {
            $res = Http::asForm()->timeout(30)->post('https://rest.nexmo.com/sms/json', [
                'api_key' => $s['api_key'],
                'api_secret' => $s['api_secret'],
                'to' => ltrim($payload->to, '+'),
                'from' => $payload->from ?: ($s['from'] ?? 'SMS'),
                'text' => $payload->body,
                'type' => \App\Services\Sms\SegmentCounter::encoding($payload->body) === 'UCS2' ? 'unicode' : 'text',
            ]);
        } catch (\Throwable $e) {
            return SmsResult::failed('vonage: '.$e->getMessage());
        }

        $msg = $res->json('messages.0') ?? [];
        if (($msg['status'] ?? '1') !== '0') {
            return SmsResult::failed('vonage: '.($msg['error-text'] ?? 'rejected'), $res->body());
        }

        return new SmsResult(true, StatusMapper::map('0'), $msg['message-id'] ?? null, null,
            isset($s['cost']) ? (float) $s['cost'] : (float) ($msg['message-price'] ?? 0), $res->json());
    }

    public function parseInbound(Request $request): ?array
    {
        if ($request->filled('messageId') && $request->filled('status')) {
            return ['kind' => 'status', 'provider_message_id' => $request->input('messageId'),
                'status' => StatusMapper::map($request->input('status'))];
        }
        if ($request->filled('msisdn') && $request->filled('text')) {
            return ['kind' => 'inbound', 'from' => $request->input('msisdn'),
                'to' => $request->input('to'), 'body' => $request->input('text')];
        }
        return null;
    }
}
