<?php

namespace Tests\Unit;

use App\Services\Sms\GatewayManager;
use App\Services\Sms\SmsPayload;
use Tests\TestCase;

class SmsDriversTest extends TestCase
{
    private function manager(): GatewayManager
    {
        return new GatewayManager();
    }

    public function test_all_drivers_are_registered_with_key_and_label(): void
    {
        $manager = $this->manager();
        $available = $manager->available();

        foreach (['log', 'generic_http', 'twilio', 'vonage', 'plivo', 'infobip',
                  'messagebird', 'telnyx', 'signalwire', 'sinch', 'bulksms',
                  'msg91', 'clickatell'] as $key) {
            $this->assertArrayHasKey($key, $available, "Driver {$key} not registered");
            $driver = $manager->driver($key);
            $this->assertSame($key, $driver->key());
            $this->assertNotEmpty($driver->label());
        }
    }

    public function test_drivers_fail_cleanly_without_credentials(): void
    {
        $manager = $this->manager();
        $payload = new SmsPayload(to: '+15551230001', from: 'TEST', body: 'hi');

        foreach (array_keys($manager->available()) as $key) {
            if ($key === 'log') {
                continue; // sandbox always succeeds by design
            }
            $result = $manager->driver($key)->send($payload);
            $this->assertFalse($result->success, "Driver {$key} should fail without credentials");
            $this->assertNotEmpty($result->error);
        }
    }

    public function test_log_driver_delivers(): void
    {
        $result = $this->manager()->driver('log')->send(
            new SmsPayload(to: '+1', from: 'T', body: 'hi', settings: ['cost' => 0])
        );
        $this->assertTrue($result->success);
        $this->assertSame('delivered', $result->status);
    }
}
