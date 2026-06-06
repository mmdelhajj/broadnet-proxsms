<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\ContactGroup;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function customer(): User
    {
        $u = User::factory()->create(['status' => 'active']);
        $u->assignRole('customer');
        return $u;
    }

    public function test_customer_cannot_view_another_customers_group(): void
    {
        $a = $this->customer();
        $b = $this->customer();

        $groupB = ContactGroup::create(['user_id' => $b->id, 'name' => "B's group"]);

        // IDOR attempt: A requests B's group contacts.
        $this->actingAs($a)->get(route('contacts.index', $groupB))->assertStatus(403);
    }

    public function test_customer_cannot_view_another_customers_campaign(): void
    {
        $a = $this->customer();
        $b = $this->customer();

        $campaignB = Campaign::create([
            'user_id' => $b->id, 'name' => 'B', 'type' => 'plain',
            'body' => 'hi', 'status' => 'queuing', 'speed_limit' => 60,
        ]);

        $this->actingAs($a)->get(route('campaigns.show', $campaignB))->assertStatus(403);
    }

    public function test_customer_cannot_delete_another_customers_campaign(): void
    {
        $a = $this->customer();
        $b = $this->customer();

        $campaignB = Campaign::create([
            'user_id' => $b->id, 'name' => 'B', 'type' => 'plain',
            'body' => 'hi', 'status' => 'queuing', 'speed_limit' => 60,
        ]);

        $this->actingAs($a)->delete(route('campaigns.destroy', $campaignB))->assertStatus(403);
        $this->assertDatabaseHas('campaigns', ['id' => $campaignB->id]);
    }

    public function test_subaccount_shares_parent_data(): void
    {
        $parent = $this->customer();
        $sub = User::factory()->create(['parent_id' => $parent->id, 'status' => 'active']);
        $sub->assignRole('sub-account');

        $group = ContactGroup::create(['user_id' => $parent->id, 'name' => 'Shared']);

        // Sub-account belongs to the same tenant -> may view parent's group.
        $this->actingAs($sub)->get(route('contacts.index', $group))->assertStatus(200);
    }
}
