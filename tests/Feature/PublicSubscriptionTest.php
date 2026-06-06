<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_subscribe_and_unsubscribe(): void
    {
        $owner = User::factory()->create();
        $group = ContactGroup::create([
            'user_id' => $owner->id, 'name' => 'Newsletter', 'public_subscribe' => true,
        ]);
        $token = $group->fresh()->public_token;
        $this->assertNotEmpty($token);

        // Subscribe adds a contact.
        $this->post("/s/{$token}", ['phone' => '+15551234567', 'first_name' => 'Al'])
            ->assertOk();
        $this->assertDatabaseHas('contacts', ['group_id' => $group->id, 'phone' => '+15551234567', 'subscribed' => true]);

        // Unsubscribe flips it + blacklists.
        $this->post("/u/{$token}", ['phone' => '+15551234567'])->assertOk();
        $this->assertDatabaseHas('contacts', ['phone' => '+15551234567', 'subscribed' => false]);
        $this->assertTrue(Blacklist::where('user_id', $owner->id)->where('phone', '+15551234567')->exists());
    }

    public function test_disabled_group_is_not_public(): void
    {
        $owner = User::factory()->create();
        $group = ContactGroup::create(['user_id' => $owner->id, 'name' => 'Private', 'public_subscribe' => false]);
        $this->get('/s/'.$group->fresh()->public_token)->assertNotFound();
    }
}
