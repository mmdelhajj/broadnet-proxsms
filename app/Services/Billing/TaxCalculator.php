<?php

namespace App\Services\Billing;

use App\Models\Setting;

/**
 * Server-side money math for invoices/checkout.
 *
 * Fixes the classic "Stripe/Razorpay tax & total" bugs:
 *  - tax and total are ALWAYS computed on the server from the configured rate;
 *    the client-submitted total is never trusted.
 *  - rounding is done once, to 2 decimals, half-up, per component.
 *  - gateways that want integer minor units (Stripe cents, Razorpay paise) get
 *    them from one place (`minorUnits`) so the amount charged always equals the
 *    invoice total.
 */
class TaxCalculator
{
    public function taxPercent(): float
    {
        return (float) Setting::get('tax_percent', 0);
    }

    /**
     * @return array{subtotal:float, tax_percent:float, tax:float, total:float}
     */
    public function breakdown(float $subtotal, ?float $taxPercent = null): array
    {
        $subtotal = $this->round($subtotal);
        $rate = $taxPercent ?? $this->taxPercent();
        $tax = $this->round($subtotal * $rate / 100);
        $total = $this->round($subtotal + $tax);

        return [
            'subtotal' => $subtotal,
            'tax_percent' => $rate,
            'tax' => $tax,
            'total' => $total,
        ];
    }

    /** Integer minor units (cents/paise) for a major-unit amount. */
    public function minorUnits(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function round(float $value): float
    {
        return round($value, 2);
    }
}
