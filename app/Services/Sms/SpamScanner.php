<?php

namespace App\Services\Sms;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Anti-fraud: scans message bodies against the configured spam/illegal word list
 * and alerts admins when a customer sends flagged content.
 */
class SpamScanner
{
    /** @return string[] matched spam words (empty = clean) */
    public function scan(string $text): array
    {
        $words = $this->words();
        if (empty($words)) {
            return [];
        }

        $hay = mb_strtolower($text);
        $matched = [];
        foreach ($words as $w) {
            if ($w !== '' && str_contains($hay, mb_strtolower($w))) {
                $matched[] = $w;
            }
        }
        return array_values(array_unique($matched));
    }

    public function isSpam(string $text): bool
    {
        return ! empty($this->scan($text));
    }

    /** Scan and, if flagged, notify admins. Returns the matched words. */
    public function scanAndAlert(string $text, ?User $sender = null, ?string $context = null): array
    {
        $matched = $this->scan($text);
        if (empty($matched)) {
            return [];
        }

        $summary = sprintf(
            "Flagged content from %s%s: matched [%s]\n\n%s",
            $sender?->email ?? 'unknown',
            $context ? " ({$context})" : '',
            implode(', ', $matched),
            mb_substr($text, 0, 500)
        );

        Log::warning('[SpamScanner] '.$summary);

        foreach ($this->adminEmails() as $email) {
            try {
                Mail::raw($summary, fn ($m) => $m->to($email)->subject('Spam/illegal content detected'));
            } catch (\Throwable $e) {
                Log::error('[SpamScanner] alert mail failed: '.$e->getMessage());
            }
        }

        return $matched;
    }

    private function words(): array
    {
        return array_values(array_filter(array_map(
            'trim',
            explode(',', (string) Setting::get('spam_words', ''))
        )));
    }

    private function adminEmails(): array
    {
        return User::where('is_admin', true)->pluck('email')->all();
    }
}
