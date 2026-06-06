<?php

namespace Tests\Feature;

use App\Models\Automation;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Message;
use App\Models\SmsGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_birthday_automation_sends_today(): void
    {
        SmsGateway::create([
            'name' => 'Sandbox', 'driver' => 'log', 'settings' => ['cost' => 0],
            'is_active' => true, 'sms_types' => ['plain'], 'priority' => 100,
        ]);

        $owner = User::factory()->create(['balance' => 5]);
        $group = ContactGroup::create(['user_id' => $owner->id, 'name' => 'Birthdays', 'custom_fields' => ['birthday']]);

        // Contact whose birthday is today (year doesn't matter).
        Contact::create([
            'user_id' => $owner->id, 'group_id' => $group->id, 'phone' => '+15551112233',
            'first_name' => 'Al', 'custom' => ['birthday' => '1990-'.now()->format('m-d')],
            'subscribed' => true,
        ]);
        // Contact whose birthday is not today.
        Contact::create([
            'user_id' => $owner->id, 'group_id' => $group->id, 'phone' => '+15559998877',
            'first_name' => 'Bo', 'custom' => ['birthday' => '1990-01-01'], 'subscribed' => true,
        ]);

        Automation::create([
            'user_id' => $owner->id, 'name' => 'BDay', 'trigger' => 'birthday',
            'group_id' => $group->id, 'date_field' => 'birthday',
            'body' => 'Happy birthday {first_name}!', 'is_active' => true,
        ]);

        $this->artisan('automations:run')->assertSuccessful();

        // Only the birthday contact was messaged.
        $this->assertSame(1, Message::where('direction', 'outbound')->count());
        $msg = Message::first();
        $this->assertSame('+15551112233', $msg->to);
        $this->assertSame('Happy birthday Al!', $msg->body);
    }
}
