<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\SenderId;
use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SenderIdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
    }

    private function customerWithLimit(int $limit): User
    {
        $plan = Plan::create(['name' => 'Lim', 'sender_id_limit' => $limit, 'speed_limit' => 60, 'is_active' => true]);
        $u = User::factory()->create(['plan_id' => $plan->id, 'status' => 'active']);
        $u->assignRole('customer');
        return $u;
    }

    public function test_customer_can_request_a_sender_id_pending_approval(): void
    {
        $u = $this->customerWithLimit(2);

        $this->actingAs($u)->post(route('sender-ids.store'), ['sender_id' => 'MYBRAND'])->assertRedirect();

        $this->assertDatabaseHas('sender_ids', [
            'user_id' => $u->id, 'sender_id' => 'MYBRAND', 'status' => 'pending',
        ]);
    }

    public function test_plan_limit_is_enforced(): void
    {
        $u = $this->customerWithLimit(1);
        SenderId::create(['user_id' => $u->id, 'sender_id' => 'ONE', 'status' => 'approved']);

        // Second request exceeds the limit of 1.
        $this->actingAs($u)->post(route('sender-ids.store'), ['sender_id' => 'TWO'])
            ->assertSessionHasErrors('sender_id');

        $this->assertDatabaseMissing('sender_ids', ['sender_id' => 'TWO']);
    }

    public function test_direct_approval_when_provider_not_required(): void
    {
        // Default: provider approval OFF (e.g. Broadnet accepts any alphanumeric).
        \App\Models\Setting::set('sender_require_provider_approval', '0');

        $admin = User::where('email', 'admin@senddesk.test')->first();
        $u = $this->customerWithLimit(3);
        $sid = SenderId::create(['user_id' => $u->id, 'sender_id' => 'HAJJ', 'status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.sender-ids.approve', $sid))->assertRedirect();
        $sid->refresh();
        $this->assertSame('approved', $sid->status);   // usable immediately
        $this->assertTrue($sid->isUsable());
    }

    public function test_two_stage_approval_pipeline(): void
    {
        \App\Models\Setting::set('sender_require_provider_approval', '1'); // require provider

        $admin = User::where('email', 'admin@senddesk.test')->first();
        $u = $this->customerWithLimit(3);
        $sid = SenderId::create(['user_id' => $u->id, 'sender_id' => 'PENDING', 'status' => 'pending']);

        // Admin approve -> submitted to provider, NOT yet usable.
        $this->actingAs($admin)->post(route('admin.sender-ids.approve', $sid))->assertRedirect();
        $sid->refresh();
        $this->assertSame('provider_pending', $sid->status);
        $this->assertNotNull($sid->submitted_at);
        $this->assertFalse($sid->isUsable());                 // not usable until Broadnet approves
        $this->assertSame('pending', $sid->customerStatus()); // customer still sees "pending"

        // Provider (Broadnet) confirms -> final approved.
        $this->actingAs($admin)->post(route('admin.sender-ids.providerApproved', $sid))->assertRedirect();
        $sid->refresh();
        $this->assertSame('approved', $sid->status);
        $this->assertTrue($sid->isUsable());
        $this->assertSame('approved', $sid->customerStatus());
    }

    public function test_admin_can_reject_and_block(): void
    {
        $admin = User::where('email', 'admin@senddesk.test')->first();
        $u = $this->customerWithLimit(3);
        $sid = SenderId::create(['user_id' => $u->id, 'sender_id' => 'BAD', 'status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.sender-ids.reject', $sid))->assertRedirect();
        $this->assertSame('rejected', $sid->fresh()->status);
        $this->assertSame('rejected', $sid->fresh()->customerStatus());
    }

    public function test_customer_never_sees_provider_pending_as_approved(): void
    {
        $u = $this->customerWithLimit(3);
        $sid = SenderId::create(['user_id' => $u->id, 'sender_id' => 'WAIT', 'status' => 'provider_pending']);

        $this->actingAs($u)->get(route('sender-ids.index'))
            ->assertOk()
            ->assertSee('Under review')
            ->assertDontSee('Approved (Broadnet)');
    }
}
