<?php

namespace App\Services\Sms;

use App\Models\Message;

/**
 * Normalised result returned by every driver. The raw provider payload is
 * preserved for admins; `status` is already mapped to one of the 8 simplified
 * customer-facing statuses.
 */
class SmsResult
{
    public function __construct(
        public bool $success,
        public string $status,                  // one of Message::STATUS_*
        public ?string $providerMessageId = null,
        public ?string $error = null,
        public ?float $cost = null,
        public array|string|null $raw = null,
    ) {}

    public static function sent(?string $providerId, $raw = null, ?float $cost = null): self
    {
        return new self(true, Message::STATUS_SENT, $providerId, null, $cost, $raw);
    }

    public static function failed(string $error, $raw = null): self
    {
        return new self(false, Message::STATUS_FAILED, null, $error, null, $raw);
    }

    public static function rejected(string $error, $raw = null): self
    {
        return new self(false, Message::STATUS_REJECTED, null, $error, null, $raw);
    }

    public function rawString(): ?string
    {
        if (is_null($this->raw)) {
            return null;
        }
        return is_string($this->raw) ? $this->raw : json_encode($this->raw);
    }
}
