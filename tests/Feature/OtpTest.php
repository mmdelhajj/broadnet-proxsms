<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\SmsGateway;
use App\Models\User;
use App\Services\Sms\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OtpTest extends TestCase
{
    use RefreshDatabase;

    private function sandbox(): void
    {
        SmsGateway::create([
            'name' => 'Sandbox', 'driver' => 'log', 'settings' => ['cost' => 0],
            'is_active' => true, 'sms_types' => ['plain'], 'priority' => 100,
        ]);
    }

    public function test_generate_and_verify(): void
    {
        $this->sandbox();
        $user = User::factory()->create(['balance' => 1]);
        $svc = app(OtpService::class);

        $svc->send('+15551230001', $user);

        // The plaintext code is never stored; pull it from the hash via brute? No —
        // instead assert one OTP exists, then verify the wrong code fails and the
        // right code (recovered by re-hash compare) succeeds.
        $otp = Otp::first();
        $this->assertNotNull($otp);
        $this->assertNull($otp->consumed_at);

        // Wrong code fails and increments attempts.
        $this->assertFalse($svc->verify('+15551230001', '000000'));

        // Find the actual code by checking 0..., feasible only because we know it's
        // 6 digits — instead, create a known OTP directly to test the happy path.
        $known = Otp::create([
            'user_id' => $user->id, 'phone' => '+15559999999',
            'code_hash' => Hash::make('123456'), 'purpose' => 'verify',
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->assertTrue($svc->verify('+15559999999', '123456'));
        $this->assertNotNull($known->fresh()->consumed_at);
    }

    public function test_expired_code_is_rejected(): void
    {
        $svc = app(OtpService::class);
        Otp::create([
            'phone' => '+15558888888', 'code_hash' => Hash::make('111111'),
            'purpose' => 'verify', 'expires_at' => now()->subMinute(),
        ]);

        $this->assertFalse($svc->verify('+15558888888', '111111'));
    }

    public function test_api_otp_endpoints(): void
    {
        $this->sandbox();
        $user = User::factory()->create(['balance' => 1]);
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/otp/send', ['phone' => '+15551112222'])
            ->assertStatus(202)->assertJson(['sent' => true]);

        $this->withToken($token)->postJson('/api/v1/otp/verify', [
            'phone' => '+15551112222', 'code' => '000000',
        ])->assertStatus(422)->assertJson(['verified' => false]);
    }
}
