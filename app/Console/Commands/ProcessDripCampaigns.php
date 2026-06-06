<?php

namespace App\Console\Commands;

use App\Jobs\SendMessageJob;
use App\Models\DripEnrollment;
use App\Models\DripStep;
use App\Models\Message;
use App\Services\Sms\GatewayManager;
use App\Services\Sms\MessageRenderer;
use Illuminate\Console\Command;

class ProcessDripCampaigns extends Command
{
    protected $signature = 'drips:process';
    protected $description = 'Send due drip-campaign steps and advance enrollments.';

    public function handle(GatewayManager $gateways, MessageRenderer $renderer): int
    {
        $sent = 0;

        DripEnrollment::with('dripCampaign', 'contact')
            ->where('status', 'active')
            ->whereNotNull('next_send_at')
            ->where('next_send_at', '<=', now())
            ->chunkById(300, function ($enrollments) use (&$sent, $gateways, $renderer) {
                foreach ($enrollments as $e) {
                    $drip = $e->dripCampaign;
                    $contact = $e->contact;
                    if (! $drip || ! $drip->is_active || ! $contact || ! $contact->subscribed) {
                        $e->update(['status' => 'paused']);
                        continue;
                    }

                    $step = DripStep::where('drip_campaign_id', $drip->id)
                        ->where('position', $e->current_step)->first();

                    if ($step) {
                        $owner = $drip->user;
                        $gw = $gateways->resolveFor($owner, 'plain');
                        $msg = Message::create([
                            'user_id' => $drip->user_id, 'gateway_id' => $gw?->id,
                            'direction' => 'outbound', 'type' => 'plain',
                            'from' => $drip->sender_id, 'to' => $contact->phone,
                            'body' => $renderer->render($step->body, $contact->tagContext()),
                            'status' => Message::STATUS_QUEUED, 'segments' => 1,
                        ]);
                        SendMessageJob::dispatch($msg->id);
                        $sent++;
                    }

                    // Advance to the next step or complete.
                    $next = DripStep::where('drip_campaign_id', $drip->id)
                        ->where('position', $e->current_step + 1)->first();

                    if ($next) {
                        $e->update([
                            'current_step' => $e->current_step + 1,
                            'next_send_at' => now()->addMinutes($next->delay_minutes),
                        ]);
                    } else {
                        $e->update(['status' => 'completed', 'next_send_at' => null]);
                    }
                }
            });

        $this->info("Drip steps sent: {$sent}.");
        return self::SUCCESS;
    }
}
