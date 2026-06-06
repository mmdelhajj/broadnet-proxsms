<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Message;
use App\Services\Billing\BillingService;
use App\Services\Sms\GatewayManager;
use App\Services\Sms\SmsPayload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Sends exactly one message. Safe to run more than once:
 *  - ShouldBeUnique keeps duplicates out of the queue.
 *  - A row lock + status check guarantees a message is charged & sent once.
 *  - Paused campaigns release the job back to the queue instead of sending.
 */
class SendMessageJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;
    public int $backoff = 30;

    public function __construct(public int $messageId) {}

    public function uniqueId(): string
    {
        return 'send-message-' . $this->messageId;
    }

    public function uniqueFor(): int
    {
        return 3600;
    }

    public function handle(GatewayManager $gateways, BillingService $billing): void
    {
        // Claim the message: only one worker can move it out of "queued".
        $message = DB::transaction(function () {
            /** @var Message|null $m */
            $m = Message::query()->lockForUpdate()->find($this->messageId);
            if (! $m || $m->status !== Message::STATUS_QUEUED) {
                return null; // already processed elsewhere — idempotent no-op
            }
            $m->update(['status' => Message::STATUS_SENDING]);
            return $m;
        });

        if (! $message) {
            return;
        }

        $campaign = $message->campaign_id ? Campaign::find($message->campaign_id) : null;

        // Respect pause/stop: put the message back to queued and retry later.
        if ($campaign && $campaign->isPaused()) {
            $message->update(['status' => Message::STATUS_QUEUED]);
            $this->release(60);
            return;
        }

        // Resolve gateway (campaign override -> auto-route).
        $gateway = $message->gateway
            ?? ($campaign?->gateway)
            ?? $gateways->resolveFor($message->user, $message->type);

        if (! $gateway) {
            $this->fail($message, $campaign, 'No active sending server available');
            return;
        }

        // Cost = per-segment unit price * segments. Charge BEFORE sending; refund on failure.
        $unit = (float) $gateway->setting('cost', 0);
        $cost = round($unit * max(1, $message->segments), 4);

        if ($cost > 0 && ! $billing->charge($message->user, $cost, "SMS to {$message->to}", $message)) {
            $this->fail($message, $campaign, 'Insufficient balance', charged: false);
            return;
        }

        $payload = new SmsPayload(
            to: $message->to,
            from: $message->from,
            body: (string) $message->body,
            type: $message->type,
            mediaUrl: $message->media_url,
            settings: $gateway->settings ?? [],
            messageId: $message->id,
        );

        $result = $gateways->driverForGateway($gateway)->send($payload);

        if (! $result->success && $cost > 0) {
            $billing->refund($message->user, $cost, "Refund failed SMS {$message->id}", $message);
            $cost = 0;
        }

        $message->update([
            'gateway_id' => $gateway->id,
            'status' => $result->status,
            'provider_message_id' => $result->providerMessageId,
            'raw_response' => $result->rawString(),
            'error' => $result->error,
            'cost' => $cost,
            'sent_at' => $result->success ? now() : null,
            'delivered_at' => $result->status === Message::STATUS_DELIVERED ? now() : null,
        ]);

        $this->syncCampaign($campaign);
    }

    protected function fail(Message $message, ?Campaign $campaign, string $error, bool $charged = true): void
    {
        $message->update(['status' => Message::STATUS_FAILED, 'error' => $error]);
        $this->syncCampaign($campaign);
    }

    /** Recompute campaign counters and close it out when nothing is left in flight. */
    protected function syncCampaign(?Campaign $campaign): void
    {
        if (! $campaign) {
            return;
        }

        DB::transaction(function () use ($campaign) {
            /** @var Campaign $c */
            $c = Campaign::query()->lockForUpdate()->find($campaign->id);
            if (! $c) {
                return;
            }

            $counts = Message::query()
                ->where('campaign_id', $c->id)
                ->selectRaw("
                    count(*) as total,
                    sum(status in ('sent','delivered','undelivered')) as sent,
                    sum(status = 'delivered') as delivered,
                    sum(status in ('failed','rejected')) as failed,
                    sum(status in ('queued','sending')) as pending,
                    coalesce(sum(cost),0) as cost
                ")->first();

            $c->sent = (int) $counts->sent;
            $c->delivered = (int) $counts->delivered;
            $c->failed = (int) $counts->failed;
            $c->cost = (float) $counts->cost;

            $justCompleted = false;
            if ((int) $counts->pending === 0 && ! $c->isPaused() && $c->status !== Campaign::STATUS_DONE) {
                $c->status = Campaign::STATUS_DONE;
                $justCompleted = true;
            }
            $c->save();

            // Notify the owner once, when the campaign first reaches "done".
            if ($justCompleted) {
                try {
                    $c->user?->notify(new \App\Notifications\CampaignCompletedNotification($c));
                } catch (\Throwable) {
                    // ignore mail failures
                }
            }
        });
    }
}
