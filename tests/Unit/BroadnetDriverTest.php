<?php

namespace Tests\Unit;

use App\Services\Sms\Drivers\BroadnetDriver;
use App\Services\Sms\SmsPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BroadnetDriverTest extends TestCase
{
    private function driver(): BroadnetDriver
    {
        return new BroadnetDriver();
    }

    private function payload(string $body, array $settings = []): SmsPayload
    {
        return new SmsPayload(to: '+9611234567', from: 'TEST', body: $body,
            settings: array_merge(['user' => 'u', 'pass' => 'p', 'sid' => 'TEST'], $settings));
    }

    public function test_missing_credentials_fail_cleanly(): void
    {
        $r = $this->driver()->send(new SmsPayload(to: '+961', from: 'x', body: 'hi'));
        $this->assertFalse($r->success);
    }

    public function test_english_message_succeeds_and_returns_id(): void
    {
        Http::fake(['*/websmpp/websms*' => Http::response('2541524', 200)]);

        $r = $this->driver()->send($this->payload('Hello world'));

        $this->assertTrue($r->success);
        $this->assertSame('2541524', $r->providerMessageId);

        // type=1 and plain text for ASCII.
        Http::assertSent(fn ($req) => $req['type'] == 1 && $req['text'] === 'Hello world' && $req['mno'] === '9611234567');
    }

    public function test_unicode_message_is_hex_utf16(): void
    {
        Http::fake(['*' => Http::response('999', 200)]);

        $this->driver()->send($this->payload('café')); // non-ASCII

        Http::assertSent(function ($req) {
            // 'café' -> UTF-16BE hex 00630061006600E9 (uppercase).
            return $req['type'] == 2 && strtoupper($req['text']) === '00630061006600E9';
        });
    }

    public function test_error_response_is_a_failure(): void
    {
        Http::fake(['*' => Http::response('ERROR - HTTP04 --> Invalid Password', 200)]);

        $r = $this->driver()->send($this->payload('hi'));

        $this->assertFalse($r->success);
        $this->assertStringContainsString('HTTP04', $r->error);
    }

    public function test_parses_web_dlr(): void
    {
        $req = Request::create('/webhooks/sms/1', 'POST', [
            'MessageId' => '521452541', 'Source' => 'TEST',
            'Destination' => '9611234567', 'Status' => 'DELIVRD',
        ]);

        $parsed = $this->driver()->parseInbound($req);
        $this->assertSame('status', $parsed['kind']);
        $this->assertSame('521452541', $parsed['provider_message_id']);
        $this->assertSame('delivered', $parsed['status']);
    }
}
