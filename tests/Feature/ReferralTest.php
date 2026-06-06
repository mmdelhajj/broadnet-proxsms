<?php

namespace Tests\Feature;

use App\Models\ReferralReward;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
        Setting::set('referral_reward', '5');
    }

    public function test_registration_with_referral_rewards_the_referrer(): void
    {
        $referrer = User::factory()->create(['referral_code' => 'ABC12345', 'wallet_balance' => 0]);
        $referrer->assignRole('customer');

        // Visit register with ?ref, then submit.
        $this->get(route('register').'?ref=ABC12345')->assertOk();
        $this->post(route('register'), [
            'name' => 'New Person', 'email' => 'new@x.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect();

        $new = User::where('email', 'new@x.test')->first();
        $this->assertSame($referrer->id, $new->referred_by);
        $this->assertNotEmpty($new->referral_code);

        // Referrer earned the reward in their wallet, once.
        $this->assertEquals(5.0, round((float) $referrer->fresh()->wallet_balance, 2));
        $this->assertSame(1, ReferralReward::where('referrer_id', $referrer->id)->count());
    }

    public function test_wallet_redeem_moves_to_sms_balance(): void
    {
        $user = User::factory()->create(['wallet_balance' => 10, 'balance' => 0]);
        $user->assignRole('customer');

        $this->actingAs($user)->post(route('referrals.redeem'), ['amount' => 7])->assertRedirect();

        $this->assertEquals(3.0, round((float) $user->fresh()->wallet_balance, 2));
        $this->assertEquals(7.0, round((float) $user->fresh()->balance, 2));
    }
}
