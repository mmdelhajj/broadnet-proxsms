<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
        $this->seed(\Database\Seeders\LanguageSeeder::class);
    }

    public function test_customer_portal_pages_load(): void
    {
        $customer = User::where('email', 'customer@senddesk.test')->first();
        $this->actingAs($customer);

        foreach ([
            '/dashboard', '/quick-send', '/campaigns', '/campaigns/create',
            '/groups', '/groups/create', '/history', '/sender-ids',
            '/templates', '/templates/create', '/billing', '/buy-credits',
            '/developers', '/developers/docs', '/numbers', '/keywords',
            '/automations', '/announcements', '/drips', '/drips/create',
        ] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_admin_portal_pages_load(): void
    {
        $admin = User::where('email', 'admin@senddesk.test')->first();
        $this->actingAs($admin);

        foreach ([
            '/admin', '/admin/users', '/admin/gateways', '/admin/gateways/create',
            '/admin/plans', '/admin/plans/create', '/admin/blacklist', '/admin/settings',
            '/admin/payments', '/admin/announcements', '/admin/languages',
            '/admin/email-templates', '/admin/scheduler', '/admin/gateways/create',
            '/admin/sender-ids',
        ] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_customer_cannot_reach_admin(): void
    {
        $customer = User::where('email', 'customer@senddesk.test')->first();
        $this->actingAs($customer)->get('/admin')->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
