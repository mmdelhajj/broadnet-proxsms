<?php

namespace Tests\Unit;

use App\Services\Billing\TaxCalculator;
use PHPUnit\Framework\TestCase;

class TaxCalculatorTest extends TestCase
{
    private TaxCalculator $calc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calc = new TaxCalculator();
    }

    public function test_simple_tax_and_total(): void
    {
        $b = $this->calc->breakdown(100.0, 8.0);
        $this->assertSame(100.0, $b['subtotal']);
        $this->assertSame(8.0, $b['tax']);
        $this->assertSame(108.0, $b['total']);
    }

    public function test_rounding_is_half_up_to_two_decimals(): void
    {
        // 9.99 * 7.5% = 0.74925 -> 0.75
        $b = $this->calc->breakdown(9.99, 7.5);
        $this->assertSame(0.75, $b['tax']);
        $this->assertSame(10.74, $b['total']);
    }

    public function test_total_always_equals_subtotal_plus_tax(): void
    {
        foreach ([[0.10, 10.0], [33.33, 13.0], [1.005, 20.0], [199.95, 5.0]] as [$sub, $rate]) {
            $b = $this->calc->breakdown($sub, $rate);
            $this->assertEqualsWithDelta($b['subtotal'] + $b['tax'], $b['total'], 0.0001,
                "total != subtotal+tax for {$sub}@{$rate}%");
        }
    }

    public function test_zero_tax(): void
    {
        $b = $this->calc->breakdown(50.0, 0.0);
        $this->assertSame(0.0, $b['tax']);
        $this->assertSame(50.0, $b['total']);
    }

    public function test_minor_units_match_total_for_gateways(): void
    {
        // Stripe/Razorpay charge integer minor units; must equal the invoice total.
        $b = $this->calc->breakdown(10.0, 8.5);   // total 10.85
        $this->assertSame(1085, $this->calc->minorUnits($b['total']));
    }
}
