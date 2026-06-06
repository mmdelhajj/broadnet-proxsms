<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use App\Services\Sms\StatusMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** SignalWire uses a Twilio-compatible LaML API. */
class SignalWireDriver extends AbstractDriver
{
    public function key(): string { return 'signalwire'; }
    public function label(): string { return 'SignalWire'; }

    public function configSchema(): array
    {
        return [
            'space' => ['label' => 'Space (xxxx.signalwire.com)', 'type' => 'text'],
            'project_id' => ['label' => 'Project ID', 'type' => 'text'],
            'token' => ['label' => 'API Token', 'type' => 'password'],
            'from' => ['label' => 'From number', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        foreach (['space', 'project_id', 'token'] as $k) {
            if (empty($s[$k])) {
                return SmsResult::failed("signalwire: missing {$k}");
            }
        }

        $url = "https://{$s['space']}/api/laml/2010-04-01/Accounts/{$s['project_id']}/Messages.json";
        try {
            $res = Http::withBasicAuth($s['project_id'], $s['token'])->asForm()->timeout(30)->post($url, array_filter([
                'From' => $payload->from ?: ($s['from'] ?? ''),
                'To' => $payload->to,
                'Body' => $payload->body,
                'MediaUrl' => $payload->mediaUrl,
            ]));
        } catch (\Throwable $e) {
            return SmsResult::failed('signalwire: '.$e->getMessage());
        }

        if (! $res->successful()) {
            return SmsResult::failed('signalwire: '.($res->json('message') ?? 'rejected'), $res->body());
        }

        return new SmsResult(true, StatusMapper::map($res->json('status') ?? 'sent'),
            $res->json('sid'), null, isset($s['cost']) ? (float) $s['cost'] : null, $res->json());
    }

    public function parseInbound(Request $request): ?array
    {
        if ($request->filled('MessageSid') && $request->filled('MessageStatus')) {
            return ['kind' => 'status', 'provider_message_id' => $request->input('MessageSid'),
                'status' => StatusMapper::map($request->input('MessageStatus'))];
        }
        if ($request->filled('Body') && $request->filled('From')) {
            return ['kind' => 'inbound', 'from' => $request->input('From'),
                'to' => $request->input('To'), 'body' => $request->input('Body')];
        }
        return null;
    }
}
