<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Support\Facades\Http;

class SinchDriver extends AbstractDriver
{
    public function key(): string { return 'sinch'; }
    public function label(): string { return 'Sinch'; }

    public function configSchema(): array
    {
        return [
            'service_plan_id' => ['label' => 'Service Plan ID', 'type' => 'text'],
            'api_token' => ['label' => 'API Token', 'type' => 'password'],
            'region' => ['label' => 'Region host (e.g. us.sms.api.sinch.com)', 'type' => 'text'],
            'from' => ['label' => 'From', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        if (empty($s['service_plan_id']) || empty($s['api_token'])) {
            return SmsResult::failed('sinch: missing service_plan_id/api_token');
        }

        $host = $s['region'] ?? 'us.sms.api.sinch.com';
        $url = "https://{$host}/xms/v1/{$s['service_plan_id']}/batches";
        try {
            $res = Http::withToken($s['api_token'])->asJson()->timeout(30)->post($url, [
                'from' => $payload->from ?: ($s['from'] ?? ''),
                'to' => [ltrim($payload->to, '+')],
                'body' => $payload->body,
            ]);
        } catch (\Throwable $e) {
            return SmsResult::failed('sinch: '.$e->getMessage());
        }

        if (! $res->successful()) {
            return SmsResult::failed('sinch: '.($res->json('text') ?? 'rejected'), $res->body());
        }

        return SmsResult::sent($res->json('id'), $res->json(), isset($s['cost']) ? (float) $s['cost'] : null);
    }
}
