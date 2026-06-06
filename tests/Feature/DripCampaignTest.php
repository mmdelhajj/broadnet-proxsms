<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\DripCampaign;
use App\Models\DripEnrollment;
use App\Models\Message;
use App\Models\SmsGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DripCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_drip_sends_steps_in_sequence(): void
    {
        SmsGateway::create([
            'name' => 'Sandbox', 'driver' => 'log', 'settings' => ['cost' => 0],
            'is_active' => true, 'sms_types' => ['plain'], 'priority' => 100,
        ]);

        $owner = User::factory()->create(['balance' => 5]);
        $group = ContactGroup::create(['user_id' => $owner->id, 'name' => 'Leads']);
        $contact = Contact::create([
            'user_id' => $owner->id, 'group_id' => $group->id,
            'phone' => '+15551234000', 'first_name' => 'Al', 'subscribed' => true,
        ]);

        $drip = DripCampaign::create(['user_id' => $owner->id, 'name' => 'Welcome series', 'group_id' => $group->id, 'is_active' => true]);
        $drip->steps()->create(['position' => 0, 'delay_minutes' => 0, 'body' => 'Step 1 {first_name}']);
        $drip->steps()->create(['position' => 1, 'delay_minutes' => 60, 'body' => 'Step 2']);

        // Enroll at step 0, due now.
        DripEnrollment::create([
            'drip_campaign_id' => $drip->id, 'contact_id' => $contact->id,
            'current_step' => 0, 'next_send_at' => now(), 'status' => 'active',
        ]);

        // First run sends step 0 and advances to step 1 (due in 60 min).
        $this->artisan('drips:process')->assertSuccessful();
        $this->assertSame(1, Message::where('to', '+15551234000')->count());
        $this->assertSame('Step 1 Al', Message::first()->body);

        $e = DripEnrollment::first();
        $this->assertSame(1, $e->current_step);
        $this->assertSame('active', $e->status);

        // Not due yet -> nothing sent.
        $this->artisan('drips:process')->assertSuccessful();
        $this->assertSame(1, Message::where('to', '+15551234000')->count());

        // Fast-forward past the delay -> step 1 sends and enrollment completes.
        $e->update(['next_send_at' => now()->subMinute()]);
        $this->artisan('drips:process')->assertSuccessful();
        $this->assertSame(2, Message::where('to', '+15551234000')->count());
        $this->assertSame('completed', DripEnrollment::first()->status);
    }
}
