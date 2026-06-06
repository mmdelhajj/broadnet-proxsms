<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
    }

    private function tokenFor(string $email): string
    {
        return User::where('email', $email)->first()->createToken('test')->plainTextToken;
    }

    public function test_ping_is_public(): void
    {
        $this->getJson('/api/v1/ping')->assertOk()->assertJson(['ok' => true]);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/balance')->assertUnauthorized();
        $this->postJson('/api/v1/sms/send', ['to' => '+1', 'message' => 'hi'])->assertUnauthorized();
    }

    public function test_balance_endpoint_with_token(): void
    {
        $token = $this->tokenFor('customer@senddesk.test');

        $this->withToken($token)->getJson('/api/v1/balance')
            ->assertOk()
            ->assertJsonStructure(['balance', 'currency']);
    }

    public function test_send_endpoint_queues_messages(): void
    {
        $token = $this->tokenFor('customer@senddesk.test');

        $this->withToken($token)->postJson('/api/v1/sms/send', [
            'to' => ['+15551230001', '+15551230002'],
            'message' => 'Hello from the API',
            'type' => 'plain',
        ])->assertStatus(202)
          ->assertJson(['queued' => 2]);

        // Sync queue -> messages exist and were delivered by the sandbox gateway.
        $this->assertSame(2, Message::where('direction', 'outbound')->count());
    }

    public function test_send_rejects_disallowed_type_when_plan_restricts(): void
    {
        $user = User::where('email', 'customer@senddesk.test')->first();
        $user->plan->update(['allowed_sms_types' => ['plain']]);
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/sms/send', [
            'to' => '+15551230001', 'message' => 'hi', 'type' => 'whatsapp',
        ])->assertStatus(422);
    }
}
