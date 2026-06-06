<?php

namespace App\Console\Commands;

use App\Jobs\DispatchCampaignJob;
use App\Models\Campaign;
use Illuminate\Console\Command;

class DispatchScheduledCampaigns extends Command
{
    protected $signature = 'campaigns:dispatch-scheduled';

    protected $description = 'Queue campaigns whose scheduled time has arrived (and advance recurring ones).';

    public function handle(): int
    {
        // One-off scheduled campaigns that are due and not yet started.
        $due = Campaign::query()
            ->where('status', Campaign::STATUS_QUEUED)
            ->whereNull('locked_at')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->limit(200)
            ->get();

        foreach ($due as $campaign) {
            DispatchCampaignJob::dispatch($campaign->id);
            $this->info("Dispatched scheduled campaign #{$campaign->id} ({$campaign->name}).");

            // Recurring: schedule the next occurrence.
            if ($campaign->recurring) {
                $next = match ($campaign->recurring) {
                    'daily' => $campaign->scheduled_at->copy()->addDay(),
                    'weekly' => $campaign->scheduled_at->copy()->addWeek(),
                    'monthly' => $campaign->scheduled_at->copy()->addMonth(),
                    'yearly' => $campaign->scheduled_at->copy()->addYear(),
                    default => null,
                };
                if ($next) {
                    $campaign->update(['next_run_at' => $next]);
                }
            }
        }

        $this->info("Processed {$due->count()} scheduled campaign(s).");

        return self::SUCCESS;
    }
}
