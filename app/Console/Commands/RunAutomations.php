<?php

namespace App\Console\Commands;

use App\Jobs\SendMessageJob;
use App\Models\Automation;
use App\Models\Message;
use App\Services\Sms\GatewayManager;
use App\Services\Sms\MessageRenderer;
use Illuminate\Console\Command;

class RunAutomations extends Command
{
    protected $signature = 'automations:run';
    protected $description = 'Fire date-triggered automations (e.g. birthdays) for today.';

    public function handle(GatewayManager $gateways, MessageRenderer $renderer): int
    {
        $today = now()->format('m-d');
        $sent = 0;

        Automation::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('last_run_on')->orWhereDate('last_run_on', '<', now()->toDateString()))
            ->with('group')
            ->chunkById(100, function ($automations) use ($today, &$sent, $gateways, $renderer) {
                foreach ($automations as $auto) {
                    if (! $auto->group) {
                        continue;
                    }
                    $owner = $auto->user;

                    $auto->group->contacts()->where('subscribed', true)->chunkById(500, function ($contacts) use ($auto, $today, &$sent, $gateways, $renderer, $owner) {
                        foreach ($contacts as $contact) {
                            $value = (string) ($contact->custom[$auto->date_field] ?? '');
                            if ($value === '') {
                                continue;
                            }
                            // Match the MM-DD portion regardless of year format.
                            if (! str_contains($value, $today) && substr($value, 5) !== $today && substr($value, 0, 5) !== $today) {
                                continue;
                            }

                            $body = $renderer->render($auto->body, $contact->tagContext());
                            $gw = $gateways->resolveFor($owner, 'plain');
                            $msg = Message::create([
                                'user_id' => $auto->user_id,
                                'gateway_id' => $gw?->id,
                                'direction' => 'outbound', 'type' => 'plain',
                                'from' => $auto->sender_id, 'to' => $contact->phone,
                                'body' => $body, 'status' => Message::STATUS_QUEUED, 'segments' => 1,
                            ]);
                            SendMessageJob::dispatch($msg->id);
                            $sent++;
                        }
                    });

                    $auto->update(['last_run_on' => now()->toDateString()]);
                }
            });

        $this->info("Automations fired {$sent} message(s).");

        return self::SUCCESS;
    }
}
