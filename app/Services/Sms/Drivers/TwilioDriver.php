<?php

namespace App\Services\Sms\Drivers;

use App\Models\Message;
use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use App\Services\Sms\StatusMapper;
use Illuminate\Http\Request;
use Twilio\Rest\Client;

class TwilioDriver extends AbstractDriver
{
    public function key(): string
    {
        return 'twilio';
    }

    public function label(): string
    {
        return 'Twilio';
    }

    public function configSchema(): array
    {
        return [
            'sid' => ['label' => 'Account SID', 'type' => 'text'],
            'token' => ['label' => 'Auth Token', 'type' => 'password'],
            'from' => ['label' => 'Default From / Messaging Service SID', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        $sid = $s['sid'] ?? null;
        $token = $s['token'] ?? null;
        $from = $payload->from ?: ($s['from'] ?? null);

        if (! $sid || ! $token || ! $from) {
            return SmsResult::failed('twilio: missing sid/token/from');
        }

        $to = $payload->to;
        if ($payload->type === 'whatsapp') {
            $to = 'whatsapp:' . $to;
            $from = str_starts_with($from, 'whatsapp:') ? $from : 'whatsapp:' . $from;
        }

        $options = ['from' => $from, 'body' => $payload->body];
        if (in_array($payload->type, ['mms', 'whatsapp'], true) && $payload->mediaUrl) {
            $options['mediaUrl'] = [$payload->mediaUrl];
        }
        if ($cb = $s['status_callback'] ?? null) {
            $options['statusCallback'] = $cb;
        }

        try {
            $client = new Client($sid, $token);
            $msg = $client->messages->create($to, $options);
        } catch (\Throwable $e) {
            return SmsResult::failed('twilio: ' . $e->getMessage());
        }

        return new SmsResult(
            success: true,
            status: StatusMapper::map($msg->status ?? 'queued', Message::STATUS_SENT),
            providerMessageId: $msg->sid ?? null,
            error: null,
            cost: isset($s['cost']) ? (float) $s['cost'] : (is_numeric($msg->price ?? null) ? abs((float) $msg->price) : null),
            raw: ['sid' => $msg->sid ?? null, 'status' => $msg->status ?? null],
        );
    }

    public function parseInbound(Request $request): ?array
    {
        // Delivery status callback.
        if ($request->filled('MessageStatus') && $request->filled('MessageSid')) {
            return [
                'kind' => 'status',
                'provider_message_id' => $request->input('MessageSid'),
                'status' => StatusMapper::map($request->input('MessageStatus')),
            ];
        }

        // Inbound (MO) message.
        if ($request->filled('Body') && $request->filled('From')) {
            return [
                'kind' => 'inbound',
                'from' => $request->input('From'),
                'to' => $request->input('To'),
                'body' => $request->input('Body'),
            ];
        }

        return null;
    }
}
