<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use App\Services\Sms\StatusMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Broadnet "Advance Messaging Systems" websmpp HTTP API.
 *
 *   GET {base}/websmpp/websms?user=&pass=&sid=&mno=&type=&text=
 *   Success  -> bare numeric message id (e.g. 2541524)
 *   Failure  -> "ERROR - HTTP04 --> Invalid Password"
 *
 * type: 1 English (160), 2 Unicode (70, UTF-16BE hex), 3 Special, 4 Arabic.
 * Delivery reports (Web DLR) are POSTed back to /webhooks/sms/{gateway}.
 */
class BroadnetDriver extends AbstractDriver
{
    public function key(): string { return 'broadnet'; }
    public function label(): string { return 'Broadnet / Advance Messaging (websmpp)'; }

    public function configSchema(): array
    {
        return [
            'base_url' => ['label' => 'Base URL', 'type' => 'text'],     // http://smppa3.broadnet.me:8080
            'user' => ['label' => 'System ID (user)', 'type' => 'text'],
            'pass' => ['label' => 'Password', 'type' => 'password'],
            'sid' => ['label' => 'Default Sender ID', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['user']) || empty($s['pass'])) {
            return SmsResult::failed('broadnet: missing user/pass');
        }

        $base = rtrim($s['base_url'] ?? 'http://smppa3.broadnet.me:8080', '/');
        [$type, $text] = $this->encode($payload->body);

        $params = [
            'user' => $s['user'],
            'pass' => $s['pass'],
            'sid' => $payload->from ?: ($s['sid'] ?? ''),
            'mno' => ltrim($payload->to, '+'),
            'type' => $type,
            'text' => $text,
        ];

        // Optional scheduling passed through the gateway settings.
        if (! empty($s['gmt']) && ! empty($s['schtime'])) {
            $params['gmt'] = $s['gmt'];
            $params['schtime'] = $s['schtime'];
        }

        try {
            $res = Http::timeout(30)->get("{$base}/websmpp/websms", $params);
        } catch (\Throwable $e) {
            return SmsResult::failed('broadnet: '.$e->getMessage());
        }

        $body = trim($res->body());

        if (! $res->successful()) {
            return SmsResult::failed('broadnet: HTTP '.$res->status(), $body);
        }

        // Success = a bare numeric id; anything with ERROR (or non-numeric) is a failure.
        if (stripos($body, 'ERROR') !== false || ! preg_match('/^\d+$/', $body)) {
            return SmsResult::failed('broadnet: '.$body, $body);
        }

        return SmsResult::sent($body, $body, isset($s['cost']) ? (float) $s['cost'] : null);
    }

    /** Pick the message type + encode the body the way Broadnet expects. */
    private function encode(string $text): array
    {
        // Pure ASCII -> English (type 1), send as-is.
        if (preg_match('/^[\x09\x0A\x0D\x20-\x7E]*$/', $text)) {
            return [1, $text];
        }
        // Otherwise Unicode (type 2): continuous uppercase UTF-16BE hex.
        $hex = strtoupper(bin2hex(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')));
        return [2, $hex];
    }

    public function parseInbound(Request $request): ?array
    {
        // Web DLR: MessageId, Source, Destination, Status, SubmitDate, DoneDate.
        if ($request->filled('MessageId') && $request->filled('Status')) {
            return [
                'kind' => 'status',
                'provider_message_id' => $request->input('MessageId'),
                'status' => StatusMapper::map($request->input('Status')),
            ];
        }
        return null;
    }
}
