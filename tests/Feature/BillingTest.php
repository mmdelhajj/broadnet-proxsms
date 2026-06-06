<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_charge_fails_on_insufficient_balance(): void
    {
        $billing = app(BillingService::class);
        $user = User::factory()->create(['balance' => 0.03]);

        $this->assertFalse($billing->charge($user, 0.05, 'too much'));
        $this->assertEquals(0.03, round((float) $user->fresh()->balance, 2));
        $this->assertSame(0, $user->transactions()->count());
    }

    public function test_charge_topup_and_refund_track_balance_and_log(): void
    {
        $billing = app(BillingService::class);
        $user = User::factory()->create(['balance' => 1.00]);

        $this->assertTrue($billing->charge($user, 0.40, 'send'));
        $this->assertEquals(0.60, round((float) $user->fresh()->balance, 2));

        $billing->topUp($user, 5.00);
        $this->assertEquals(5.60, round((float) $user->fresh()->balance, 2));

        $billing->refund($user, 0.40);
        $this->assertEquals(6.00, round((float) $user->fresh()->balance, 2));

        // charge + topup + refund = 3 transactions.
        $this->assertSame(3, $user->transactions()->count());
    }

    public function test_subaccount_charges_draw_from_parent_balance(): void
    {
        $billing = app(BillingService::class);
        $parent = User::factory()->create(['balance' => 2.00]);
        $sub = User::factory()->create(['parent_id' => $parent->id, 'balance' => 0]);

        $this->assertTrue($billing->charge($sub, 1.50, 'sub send'));

        // The parent (account owner) was debited, not the sub-account.
        $this->assertEquals(0.50, round((float) $parent->fresh()->balance, 2));
        $this->assertSame(1, $parent->transactions()->count());
    }
}
