<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\SmsGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundKeywordTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbound_stop_unsubscribes_and_blacklists(): void
    {
        $owner = User::factory()->create();
        $gateway = SmsGateway::create([
            'name' => 'TW', 'driver' => 'twilio', 'settings' => [], 'is_active' => true,
            'supports_inbound' => true, 'user_id' => $owner->id, 'sms_types' => ['plain'],
        ]);
        $group = ContactGroup::create(['user_id' => $owner->id, 'name' => 'G']);
        $contact = Contact::create([
            'user_id' => $owner->id, 'group_id' => $group->id,
            'phone' => '+15557654321', 'subscribed' => true,
        ]);

        // Twilio-style inbound MO webhook.
        $this->post(route('webhooks.sms', $gateway), [
            'From' => '+15557654321', 'To' => '+15550001111', 'Body' => 'STOP',
        ])->assertOk();

        $this->assertFalse($contact->fresh()->subscribed);
        $this->assertTrue(Blacklist::where('user_id', $owner->id)->where('phone', '+15557654321')->exists());
    }
}
