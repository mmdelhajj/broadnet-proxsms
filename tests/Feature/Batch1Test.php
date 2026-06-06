<?php

namespace Tests\Feature;

use App\Models\CreditTransfer;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Billing\BillingService;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch1Test extends TestCase
{
    use RefreshDatabase;

    public function test_credit_transfer_is_atomic_with_fee(): void
    {
        $billing = app(BillingService::class);
        $a = User::factory()->create(['balance' => 100]);
        $b = User::factory()->create(['balance' => 0]);

        // 50 + 5% fee = 52.50 debited from A; 50 credited to B.
        $this->assertTrue($billing->transfer($a, $b, 50.0, 2.5, 'thanks'));
        $this->assertEquals(47.50, round((float) $a->fresh()->balance, 2));
        $this->assertEquals(50.0, round((float) $b->fresh()->balance, 2));
        $this->assertSame(1, CreditTransfer::count());
    }

    public function test_transfer_blocks_insufficient_balance_and_self(): void
    {
        $billing = app(BillingService::class);
        $a = User::factory()->create(['balance' => 10]);
        $b = User::factory()->create(['balance' => 0]);

        $this->assertFalse($billing->transfer($a, $b, 50.0));      // insufficient
        $this->assertFalse($billing->transfer($a, $a, 5.0));        // self
        $this->assertEquals(10.0, round((float) $a->fresh()->balance, 2));
    }

    public function test_admin_can_impersonate_and_return(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
        $admin = User::where('email', 'admin@senddesk.test')->first();
        $customer = User::where('email', 'customer@senddesk.test')->first();

        $this->actingAs($admin)
            ->post(route('admin.users.impersonate', $customer))
            ->assertRedirect(route('dashboard'));
        $this->assertSame($customer->id, auth()->id());

        $this->get(route('impersonate.stop'))->assertRedirect(route('admin.dashboard'));
        $this->assertSame($admin->id, auth()->id());
    }

    public function test_cannot_impersonate_admin(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
        $admin = User::where('email', 'admin@senddesk.test')->first();
        $other = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.users.impersonate', $other))->assertStatus(403);
    }

    public function test_email_template_renders_placeholders(): void
    {
        $t = EmailTemplate::create([
            'key' => 'x', 'name' => 'X', 'subject' => 'Hi {name}',
            'body' => 'Balance {balance}', 'enabled' => true,
        ]);
        $r = $t->render(['name' => 'Al', 'balance' => '9.99']);
        $this->assertSame('Hi Al', $r['subject']);
        $this->assertSame('Balance 9.99', $r['body']);
    }

    public function test_ai_generate_without_key_returns_error(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
        $customer = User::where('email', 'customer@senddesk.test')->first();

        // No OpenAI key configured -> clean 422.
        $this->actingAs($customer)
            ->postJson(route('ai.generate'), ['prompt' => 'sale this weekend'])
            ->assertStatus(422)->assertJson(['ok' => false]);
    }
}
