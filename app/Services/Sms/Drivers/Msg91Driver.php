<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Support\Facades\Http;

class Msg91Driver extends AbstractDriver
{
    public function key(): string { return 'msg91'; }
    public function label(): string { return 'MSG91'; }

    public function configSchema(): array
    {
        return [
            'authkey' => ['label' => 'Auth Key', 'type' => 'password'],
            'from' => ['label' => 'Sender ID', 'type' => 'text'],
            'route' => ['label' => 'Route (default 4)', 'type' => 'text'],
            'dlt_te_id' => ['label' => 'DLT Template ID (India)', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['authkey'])) {
            return SmsResult::failed('msg91: missing authkey');
        }

        try {
            $res = Http::timeout(30)->get('https://api.msg91.com/api/sendhttp.php', array_filter([
                'authkey' => $s['authkey'],
                'mobiles' => ltrim($payload->to, '+'),
                'message' => $payload->body,
                'sender' => $payload->from ?: ($s['from'] ?? 'SMSIND'),
                'route' => $s['route'] ?? '4',
                'DLT_TE_ID' => $s['dlt_te_id'] ?? null,
                'response' => 'json',
            ]));
        } catch (\Throwable $e) {
            return SmsResult::failed('msg91: '.$e->getMessage());
        }

        $body = $res->body();
        // MSG91 returns a request id string on success, or {"type":"error",...}.
        if (! $res->successful() || str_contains($body, '"type":"error"')) {
            return SmsResult::failed('msg91: rejected', $body);
        }

        $id = $res->json('message') ?? trim($body, "\" \n");
        return SmsResult::sent($id, $body, isset($s['cost']) ? (float) $s['cost'] : null);
    }
}
