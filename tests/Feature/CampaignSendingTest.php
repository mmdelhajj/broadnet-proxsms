<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Campaign;
use App\Models\Message;
use App\Models\SmsGateway;
use App\Models\User;
use App\Services\Sms\CampaignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignSendingTest extends TestCase
{
    use RefreshDatabase;

    private function gateway(float $cost = 0.05): SmsGateway
    {
        return SmsGateway::create([
            'name' => 'Sandbox',
            'driver' => 'log',
            'settings' => ['cost' => $cost],
            'is_active' => true,
            'sms_types' => ['plain'],
            'priority' => 100,
        ]);
    }

    public function test_pipeline_dedups_blocks_blacklist_charges_and_delivers(): void
    {
        $gw = $this->gateway(0.05);
        $customer = User::factory()->create(['balance' => 1.00]);

        // +3333 is blacklisted globally; +1111 appears twice (dedup).
        Blacklist::create(['user_id' => null, 'phone' => '+3333', 'reason' => 'test']);

        $campaign = Campaign::create([
            'user_id' => $customer->id,
            'name' => 'Test',
            'type' => 'plain',
            'body' => 'Hi {first_name} {a|a}',
            'sender_id' => 'TEST',
            'gateway_id' => $gw->id,
            'status' => Campaign::STATUS_QUEUING,
            'speed_limit' => 600,
        ]);

        $result = app(CampaignService::class)->buildAndQueue($campaign, [
            ['phone' => '+1111', 'context' => ['first_name' => 'Al']],
            ['phone' => '+1111', 'context' => ['first_name' => 'Al']], // duplicate
            ['phone' => '+2222', 'context' => ['first_name' => 'Bea']],
            ['phone' => '+3333', 'context' => ['first_name' => 'Cy']],  // blacklisted
        ]);

        $this->assertSame(2, $result['queued']);
        $this->assertSame(1, $result['blocked']);
        $this->assertSame(1, $result['duplicates']);

        // Sync queue ran everything inline.
        $campaign->refresh();
        $this->assertSame(Campaign::STATUS_DONE, $campaign->status);
        $this->assertSame(2, $campaign->delivered);
        $this->assertSame(1, $campaign->failed);

        // Two messages delivered, one rejected, none stuck.
        $this->assertSame(2, Message::where('campaign_id', $campaign->id)->where('status', 'delivered')->count());
        $this->assertSame(1, Message::where('campaign_id', $campaign->id)->where('status', 'rejected')->count());
        $this->assertSame(0, Message::where('campaign_id', $campaign->id)
            ->whereIn('status', ['queued', 'sending'])->count());

        // Merge tag rendered, no raw braces shipped.
        $msg = Message::where('to', '+1111')->first();
        $this->assertSame('Hi Al a', $msg->body);

        // Charged exactly 2 * 0.05 = 0.10.
        $this->assertEquals(0.90, round((float) $customer->fresh()->balance, 2));
        $this->assertEquals(0.10, round((float) $campaign->cost, 2));
    }

    public function test_message_send_is_idempotent_under_double_dispatch(): void
    {
        $gw = $this->gateway(0.10);
        $customer = User::factory()->create(['balance' => 1.00]);

        $campaign = Campaign::create([
            'user_id' => $customer->id, 'name' => 'Once', 'type' => 'plain',
            'body' => 'Hello', 'sender_id' => 'T', 'gateway_id' => $gw->id,
            'status' => Campaign::STATUS_QUEUING, 'speed_limit' => 600,
        ]);

        app(CampaignService::class)->buildAndQueue($campaign, [['phone' => '+1999']]);

        $message = Message::where('to', '+1999')->first();
        $this->assertSame('delivered', $message->status);

        // Re-dispatch the same message: must not send or charge again.
        \App\Jobs\SendMessageJob::dispatchSync($message->id);

        $this->assertEquals(0.90, round((float) $customer->fresh()->balance, 2));
        $this->assertSame(1, Message::where('to', '+1999')->count());
    }
}
