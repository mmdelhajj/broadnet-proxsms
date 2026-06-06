<?php

namespace App\Services\Sms\Contracts;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use Illuminate\Http\Request;

/**
 * Contract every sending server must satisfy. Implement this and register the
 * driver key in GatewayManager to make a new provider drop-in.
 */
interface SmsDriver
{
    /** Machine key, e.g. "twilio". */
    public function key(): string;

    /** Human label for the admin UI. */
    public function label(): string;

    /** Send one message. Must never throw for provider-side failures — return a failed SmsResult instead. */
    public function send(SmsPayload $payload): SmsResult;

    /**
     * Parse an inbound webhook (delivery receipt or MO message) into a
     * normalised array. Return null if the request isn't recognised.
     *
     * @return array{kind:string, provider_message_id?:string, status?:string, from?:string, to?:string, body?:string}|null
     */
    public function parseInbound(Request $request): ?array;

    /** Config fields the admin UI should render (key => [label,type]). */
    public function configSchema(): array;
}
