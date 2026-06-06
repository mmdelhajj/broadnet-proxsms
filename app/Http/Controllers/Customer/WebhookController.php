<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\SmsGateway;
use App\Services\Sms\GatewayManager;
use Illuminate\Http\Request;

/**
 * Inbound gateway endpoint: delivery receipts (DLR) and inbound (MO) messages.
 * Routing is per sending-server: /webhooks/sms/{gateway}.
 */
class WebhookController extends Controller
{
    public function handle(Request $request, SmsGateway $gateway, GatewayManager $manager)
    {
        $parsed = $manager->driverForGateway($gateway)->parseInbound($request);

        if (! $parsed) {
            return response()->json(['ignored' => true]);
        }

        if ($parsed['kind'] === 'status' && ! empty($parsed['provider_message_id'])) {
            $message = Message::where('provider_message_id', $parsed['provider_message_id'])->first();
            if ($message) {
                $message->update([
                    'status' => $parsed['status'] ?? $message->status,
                    'delivered_at' => ($parsed['status'] ?? null) === Message::STATUS_DELIVERED ? now() : $message->delivered_at,
                ]);
            }
        }

        if ($parsed['kind'] === 'inbound') {
            $ownerId = $gateway->user_id ?? optional($gateway->user)->id ?? $this->fallbackOwner();

            // Store inbound message against the gateway's dedicated customer (if any).
            Message::create([
                'user_id' => $ownerId,
                'gateway_id' => $gateway->id,
                'direction' => 'inbound',
                'type' => 'plain',
                'from' => $parsed['from'] ?? null,
                'to' => $parsed['to'] ?? null,
                'body' => $parsed['body'] ?? null,
                'status' => Message::STATUS_RECEIVED,
            ]);

            // Keyword handling: opt-out (STOP) / opt-in for the sender's number.
            $this->handleKeyword($ownerId, $parsed['from'] ?? null, $parsed['body'] ?? '');
        }

        // Plain-text "Ok" acknowledgement (Broadnet and most providers accept this).
        return response('Ok');
    }

    private function fallbackOwner(): ?int
    {
        return \App\Models\User::where('is_admin', true)->value('id');
    }

    /**
     * Process opt-in/opt-out keywords. Built-in STOP/UNSTOP always work; custom
     * per-customer keywords extend them.
     */
    private function handleKeyword(?int $ownerId, ?string $from, string $body): void
    {
        if (! $ownerId || ! $from) {
            return;
        }

        $word = strtoupper(trim($body));
        if ($word === '') {
            return;
        }

        $builtInOptOut = in_array($word, ['STOP', 'UNSUBSCRIBE', 'CANCEL', 'END', 'QUIT'], true);
        $builtInOptIn = in_array($word, ['START', 'UNSTOP', 'SUBSCRIBE'], true);

        $keyword = \App\Models\Keyword::where('user_id', $ownerId)->where('keyword', $word)->first();
        $type = $keyword?->type ?? ($builtInOptOut ? 'optout' : ($builtInOptIn ? 'optin' : null));

        if (! $type) {
            return;
        }

        // Mark matching contacts subscribed/unsubscribed.
        \App\Models\Contact::where('user_id', $ownerId)->where('phone', $from)
            ->when($keyword?->group_id, fn ($q, $g) => $q->where('group_id', $g))
            ->update(['subscribed' => $type === 'optin']);

        // Opt-out also adds the number to the customer's blacklist.
        if ($type === 'optout') {
            \App\Models\Blacklist::updateOrCreate(
                ['user_id' => $ownerId, 'phone' => $from],
                ['reason' => 'Opt-out keyword: '.$word]
            );
        } elseif ($type === 'optin') {
            \App\Models\Blacklist::where('user_id', $ownerId)->where('phone', $from)->delete();
        }
    }
}
