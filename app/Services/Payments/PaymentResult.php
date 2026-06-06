<?php

namespace App\Services\Payments;

class PaymentResult
{
    public function __construct(
        public bool $ok,
        public ?string $redirectUrl = null,   // send the customer here to pay
        public ?string $reference = null,     // provider order/session id
        public bool $completed = false,        // true if already paid (rare/manual=false)
        public ?string $error = null,
        public ?string $renderView = null,     // optional blade for client-side SDKs
        public array $viewData = [],
    ) {}

    public static function redirect(string $url, ?string $reference = null): self
    {
        return new self(true, $url, $reference);
    }

    public static function pending(?string $reference = null): self
    {
        return new self(true, null, $reference, false);
    }

    public static function fail(string $error): self
    {
        return new self(false, null, null, false, $error);
    }
}
