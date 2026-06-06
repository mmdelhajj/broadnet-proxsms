<?php

namespace App\Services\Sms;

use App\Models\SenderId;
use App\Models\Setting;
use App\Models\SmsGateway;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Handles submitting an admin-approved Sender ID to the upstream provider
 * (e.g. Broadnet) and verifying whether the provider accepted it.
 *
 * Broadnet has no "register sender" API, so submission = an automated email to
 * the registration contact, and verification = a real test-send (a HTTP06
 * "Invalid Sender ID" means the provider has not approved it yet).
 */
class SenderIdProvider
{
    public function __construct(protected GatewayManager $gateways) {}

    /** Step after admin approval: mark awaiting-provider + email the provider. */
    public function submit(SenderId $senderId, ?SmsGateway $gateway = null): void
    {
        $gateway ??= SmsGateway::where('is_active', true)->orderBy('priority')->first();

        $senderId->update([
            'status' => SenderId::PROVIDER_PENDING,
            'gateway_id' => $gateway?->id,
            'submitted_at' => now(),
            'provider_response' => null,
        ]);

        $to = Setting::get('senderid_provider_email');
        if (! $to) {
            return; // no registration email configured — admin handles manually
        }

        $sysId = $gateway?->setting('user') ?? $gateway?->setting('sid') ?? 'n/a';
        $body = "Please register the following Sender ID:\n\n"
              ."Sender ID: {$senderId->sender_id}\n"
              ."Account / System ID: {$sysId}\n"
              ."Gateway: ".($gateway?->name ?? 'n/a')."\n";

        try {
            Mail::raw($body, fn ($m) => $m->to($to)->subject('Sender ID registration request: '.$senderId->sender_id));
        } catch (\Throwable $e) {
            Log::error('[SenderIdProvider] submit mail failed: '.$e->getMessage());
        }
    }

    /**
     * Verify acceptance with the provider via a real test-send.
     * @return array{ok:bool, approved:bool, message:string}
     */
    public function verify(SenderId $senderId): array
    {
        $gateway = $senderId->gateway ?: SmsGateway::where('is_active', true)->orderBy('priority')->first();
        $testNumber = Setting::get('senderid_test_number');

        if (! $gateway) {
            return ['ok' => false, 'approved' => false, 'message' => 'No active sending server to verify against.'];
        }
        if (! $testNumber) {
            return ['ok' => false, 'approved' => false, 'message' => 'Set a verification test number in Settings first.'];
        }

        $payload = new SmsPayload(
            to: $testNumber,
            from: $senderId->sender_id,
            body: 'Sender ID verification.',
            settings: $gateway->settings ?? [],
        );

        $result = $this->gateways->driverForGateway($gateway)->send($payload);

        if ($result->success) {
            $senderId->update([
                'status' => SenderId::APPROVED,
                'provider_response' => $result->rawString(),
            ]);
            return ['ok' => true, 'approved' => true, 'message' => 'Broadnet accepted the sender ID — approved.'];
        }

        // A sender-related rejection means the provider has not approved it (yet).
        $err = strtolower((string) $result->error);
        $senderId->update(['provider_response' => $result->error]);

        if (str_contains($err, 'http06') || str_contains($err, 'sender')) {
            return ['ok' => true, 'approved' => false, 'message' => 'Broadnet has not approved this sender yet (Invalid Sender ID).'];
        }

        return ['ok' => true, 'approved' => false, 'message' => 'Provider response: '.$result->error];
    }
}
