<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sandbox driver. "Sends" by writing to the log and returns a synthetic
 * delivered result so the whole campaign -> queue -> billing -> status
 * pipeline is testable with zero credentials or cost.
 */
class LogDriver extends AbstractDriver
{
    public function key(): string
    {
        return 'log';
    }

    public function label(): string
    {
        return 'Sandbox (Log)';
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $id = (string) Str::uuid();

        Log::info('[LogDriver] SMS', [
            'to' => $payload->to,
            'from' => $payload->from,
            'type' => $payload->type,
            'body' => $payload->body,
            'provider_message_id' => $id,
        ]);

        // Deterministic: sandbox always "delivers". Cost configurable per gateway.
        return new SmsResult(
            success: true,
            status: \App\Models\Message::STATUS_DELIVERED,
            providerMessageId: $id,
            error: null,
            cost: (float) ($payload->settings['cost'] ?? 0),
            raw: ['driver' => 'log', 'id' => $id, 'status' => 'delivered'],
        );
    }
}
