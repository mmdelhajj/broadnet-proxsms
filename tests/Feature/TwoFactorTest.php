<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
    }

    public function test_user_can_enable_2fa_with_valid_code(): void
    {
        $g = app(Google2FA::class);
        $secret = $g->generateSecretKey();
        $user = User::where('email', 'customer@senddesk.test')->first();

        $this->actingAs($user)
            ->withSession(['2fa_pending_secret' => $secret])
            ->post(route('2fa.enable'), ['code' => $g->getCurrentOtp($secret)])
            ->assertRedirect(route('home'));

        $this->assertTrue($user->fresh()->two_factor_enabled);
    }

    public function test_enabled_user_is_challenged_before_dashboard(): void
    {
        $g = app(Google2FA::class);
        $secret = $g->generateSecretKey();
        $user = User::where('email', 'customer@senddesk.test')->first();
        $user->update(['two_factor_enabled' => true, 'two_factor_secret' => $secret]);

        // Without passing the challenge, the portal redirects to it.
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('2fa.challenge'));

        // A valid code passes and unlocks the portal.
        $this->actingAs($user)
            ->post(route('2fa.verify'), ['code' => $g->getCurrentOtp($secret)])
            ->assertRedirect();

        $this->actingAs($user)->withSession(['2fa_passed' => true])
            ->get('/dashboard')->assertOk();
    }
}
