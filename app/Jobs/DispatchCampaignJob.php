<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Fans a campaign out into throttled per-message jobs.
 *
 * Anti-"stuck/double-send" design:
 *  - An atomic cache lock means only one dispatcher runs per campaign at a time.
 *  - Only QUEUED messages are scheduled; re-running skips already-handled ones.
 *  - Per-message jobs are delayed to honour the plan's messages-per-minute speed
 *    limit, so a burst can't blow past the customer's allowance.
 */
class DispatchCampaignJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 120;

    public function __construct(public int $campaignId) {}

    public function uniqueId(): string
    {
        return 'dispatch-campaign-' . $this->campaignId;
    }

    public function handle(): void
    {
        $lock = Cache::lock('campaign-dispatch-' . $this->campaignId, 120);

        if (! $lock->get()) {
            return; // another dispatcher already owns this campaign
        }

        try {
            $campaign = Campaign::find($this->campaignId);
            if (! $campaign || $campaign->isPaused() || $campaign->isTerminal()) {
                return;
            }

            $campaign->update([
                'status' => Campaign::STATUS_SENDING,
                'locked_at' => now(),
                'lock_token' => (string) \Illuminate\Support\Str::uuid(),
            ]);

            $rate = max(1, $campaign->speed_limit); // messages per minute
            $i = 0;

            Message::query()
                ->where('campaign_id', $campaign->id)
                ->where('status', Message::STATUS_QUEUED)
                ->orderBy('id')
                ->chunkById(500, function ($messages) use (&$i, $rate) {
                    foreach ($messages as $message) {
                        // Stagger dispatch to respect msgs/minute without needing Redis.
                        $delaySeconds = intdiv($i * 60, $rate);
                        SendMessageJob::dispatch($message->id)->delay(now()->addSeconds($delaySeconds));
                        $i++;
                    }
                });

            if ($i === 0) {
                // Nothing to send (all blacklisted/rejected at build time).
                $campaign->update(['status' => Campaign::STATUS_DONE]);
            }
        } finally {
            $lock->release();
        }
    }
}
