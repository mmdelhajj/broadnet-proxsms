<?php

namespace App\Services\Sms;

/**
 * Provider-agnostic representation of one outbound message handed to a driver.
 * Decouples drivers from the Eloquent Message model.
 */
class SmsPayload
{
    public function __construct(
        public string $to,
        public ?string $from,
        public string $body,
        public string $type = 'plain',        // plain|voice|mms|whatsapp
        public ?string $mediaUrl = null,
        public array $settings = [],            // resolved gateway credentials/config
        public ?int $messageId = null,          // for idempotency / callbacks
    ) {}
}
