<?php

namespace App\Services\Payments;

use App\Services\Payments\Contracts\PaymentDriver;
use App\Services\Payments\Drivers\FlutterwaveDriver;
use App\Services\Payments\Drivers\ManualDriver;
use App\Services\Payments\Drivers\PayPalDriver;
use App\Services\Payments\Drivers\RazorpayDriver;
use App\Services\Payments\Drivers\StripeDriver;

class PaymentManager
{
    /** @var array<string, class-string<PaymentDriver>> */
    protected array $drivers = [
        'manual' => ManualDriver::class,
        'stripe' => StripeDriver::class,
        'paypal' => PayPalDriver::class,
        'razorpay' => RazorpayDriver::class,
        'flutterwave' => FlutterwaveDriver::class,
    ];

    protected array $resolved = [];

    public function register(string $key, string $class): void
    {
        $this->drivers[$key] = $class;
    }

    public function available(): array
    {
        $out = [];
        foreach (array_keys($this->drivers) as $key) {
            $out[$key] = $this->driver($key)->label();
        }
        return $out;
    }

    public function driver(string $key): PaymentDriver
    {
        if (! isset($this->drivers[$key])) {
            throw new \InvalidArgumentException("Unknown payment driver [{$key}].");
        }
        return $this->resolved[$key] ??= app($this->drivers[$key]);
    }
}
