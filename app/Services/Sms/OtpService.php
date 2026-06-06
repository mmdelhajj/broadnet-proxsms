<?php

namespace App\Services\Sms;

use App\Jobs\SendMessageJob;
use App\Models\Message;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public function __construct(protected GatewayManager $gateways) {}

    /**
     * Generate an OTP, persist its hash, and queue the SMS that delivers it.
     *
     * @return array{otp_id:int, expires_at:string}
     */
    public function send(string $phone, ?User $user = null, string $purpose = 'verify', int $digits = 6, int $ttlMinutes = 10): array
    {
        $phone = (new CampaignService(new MessageRenderer()))->normalise($phone);
        $code = str_pad((string) random_int(0, (10 ** $digits) - 1), $digits, '0', STR_PAD_LEFT);

        $otp = Otp::create([
            'user_id' => $user?->accountOwnerId(),
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        $gateway = $user
            ? $this->gateways->resolveFor($user, 'plain')
            : $this->gateways->resolveFor($user ?? new User(['id' => 0]), 'plain');

        $message = Message::create([
            'user_id' => $user?->accountOwnerId() ?? $this->systemOwnerId(),
            'gateway_id' => $gateway?->id,
            'direction' => 'outbound',
            'type' => 'plain',
            'to' => $phone,
            'body' => "Your verification code is {$code}",
            'status' => Message::STATUS_QUEUED,
            'segments' => 1,
        ]);

        SendMessageJob::dispatch($message->id);

        return ['otp_id' => $otp->id, 'expires_at' => $otp->expires_at->toIso8601String()];
    }

    /** Verify a submitted code against the most recent live OTP for that phone. */
    public function verify(string $phone, string $code, string $purpose = 'verify'): bool
    {
        $phone = (new CampaignService(new MessageRenderer()))->normalise($phone);

        $otp = Otp::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $otp || $otp->attempts >= 5) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            return false;
        }

        $otp->update(['consumed_at' => now()]);
        return true;
    }

    private function systemOwnerId(): ?int
    {
        return User::where('is_admin', true)->value('id');
    }
}
