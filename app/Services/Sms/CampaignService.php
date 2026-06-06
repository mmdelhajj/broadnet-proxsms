<?php

namespace App\Services\Sms;

use App\Jobs\DispatchCampaignJob;
use App\Models\Blacklist;
use App\Models\Campaign;
use App\Models\Message;
use Illuminate\Support\Carbon;

class CampaignService
{
    public function __construct(
        protected MessageRenderer $renderer,
        protected ?SpamScanner $spamScanner = null,
    ) {}

    /**
     * Materialise a campaign's recipients into Message rows, then queue it.
     *
     * @param iterable<array{phone:string, context?:array}> $recipients
     * @return array{queued:int, blocked:int, duplicates:int}
     */
    public function buildAndQueue(Campaign $campaign, iterable $recipients): array
    {
        $ownerId = $campaign->user->accountOwnerId();

        // 0. Anti-fraud: scan the body once and alert admins if it looks spammy.
        ($this->spamScanner ?? app(SpamScanner::class))
            ->scanAndAlert($campaign->body, $campaign->user, "campaign #{$campaign->id}");

        // 1. Normalise + dedup within this campaign.
        $byPhone = [];
        $duplicates = 0;
        foreach ($recipients as $r) {
            $phone = $this->normalise($r['phone'] ?? '');
            if ($phone === '') {
                continue;
            }
            if (isset($byPhone[$phone])) {
                $duplicates++;
                continue;
            }
            $byPhone[$phone] = $r['context'] ?? [];
        }

        // 2. Bulk blacklist lookup (global + this account).
        $blocked = Blacklist::blockedSet(array_keys($byPhone), $ownerId);

        $queued = 0;
        $blockedCount = 0;
        $rows = [];
        $now = now();

        foreach ($byPhone as $phone => $context) {
            $isBlocked = isset($blocked[$phone]);
            $body = $this->renderer->render($campaign->body, $context, (bool) $campaign->append_unsubscribe);
            $analysis = SegmentCounter::analyse($body);

            $rows[] = [
                'user_id' => $ownerId,
                'campaign_id' => $campaign->id,
                'gateway_id' => $campaign->gateway_id,
                'direction' => 'outbound',
                'type' => $campaign->type,
                'from' => $campaign->sender_id,
                'to' => $phone,
                'body' => $body,
                'media_url' => $campaign->media_url,
                'status' => $isBlocked ? Message::STATUS_REJECTED : Message::STATUS_QUEUED,
                'error' => $isBlocked ? 'Blacklisted number' : null,
                'segments' => max(1, $analysis['segments']),
                'encoding' => $analysis['encoding'],
                'scheduled_at' => $campaign->scheduled_at,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $isBlocked ? $blockedCount++ : $queued++;

            if (count($rows) >= 1000) {
                Message::insert($rows);
                $rows = [];
            }
        }

        if ($rows) {
            Message::insert($rows);
        }

        $campaign->update([
            'total' => $queued + $blockedCount,
            'failed' => $blockedCount,
            'status' => Campaign::STATUS_QUEUED,
        ]);

        // 3. Queue now, or leave for the scheduler if it's a future/recurring send.
        if (! $campaign->scheduled_at || Carbon::parse($campaign->scheduled_at)->isPast()) {
            DispatchCampaignJob::dispatch($campaign->id);
        }

        return ['queued' => $queued, 'blocked' => $blockedCount, 'duplicates' => $duplicates];
    }

    /** Basic E.164-ish normalisation: keep leading +, strip the rest of non-digits. */
    public function normalise(string $phone): string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return '';
        }
        $plus = str_starts_with($phone, '+') ? '+' : '';
        return $plus . preg_replace('/\D+/', '', $phone);
    }
}
