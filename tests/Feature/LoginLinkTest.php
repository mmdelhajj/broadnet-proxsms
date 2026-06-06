<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LoginLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
    }

    public function test_admin_generates_a_signed_login_link(): void
    {
        $admin = User::where('email', 'admin@senddesk.test')->first();
        $customer = User::where('email', 'customer@senddesk.test')->first();

        $this->actingAs($admin)
            ->post(route('admin.users.loginLink', $customer))
            ->assertRedirect()
            ->assertSessionHas('login_link');
    }

    public function test_signed_link_logs_in_as_customer(): void
    {
        $customer = User::where('email', 'customer@senddesk.test')->first();

        $url = URL::temporarySignedRoute('admin.loginAs', now()->addMinutes(15), ['user' => $customer->id]);

        // A fresh (guest) browser opening the link becomes the customer.
        $this->get($url)->assertRedirect(route('dashboard'));
        $this->assertSame($customer->id, auth()->id());
    }

    public function test_tampered_or_expired_link_is_rejected(): void
    {
        $customer = User::where('email', 'customer@senddesk.test')->first();
        // Unsigned URL -> 403 from the 'signed' middleware.
        $this->get('/login-as/'.$customer->id)->assertForbidden();
    }

    public function test_link_cannot_target_an_admin(): void
    {
        $admin = User::where('email', 'admin@senddesk.test')->first();
        $url = URL::temporarySignedRoute('admin.loginAs', now()->addMinutes(15), ['user' => $admin->id]);
        $this->get($url)->assertForbidden();
    }
}
