<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Setting;
use App\Models\User;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_invoice_applies_tax_and_paying_credits_balance_once(): void
    {
        Setting::set('tax_percent', '10');
        $service = app(PaymentService::class);
        $user = User::factory()->create(['balance' => 0, 'currency' => 'USD']);

        $invoice = $service->createCreditInvoice($user, 50.0, 'manual');

        // Server-side math: 50 credit + 10% tax = 55 total.
        $this->assertEquals(50.0, (float) $invoice->subtotal);
        $this->assertEquals(5.0, (float) $invoice->tax);
        $this->assertEquals(55.0, (float) $invoice->total);
        $this->assertEquals(50.0, (float) $invoice->credit_amount);
        $this->assertSame('pending', $invoice->status);

        // Pay -> balance gains the CREDIT amount (not the tax-inclusive total).
        $this->assertTrue($service->markPaid($invoice, 'ref_1'));
        $this->assertEquals(50.0, round((float) $user->fresh()->balance, 2));
        $this->assertSame('paid', $invoice->fresh()->status);

        // Idempotent: paying again does nothing.
        $this->assertFalse($service->markPaid($invoice, 'ref_1'));
        $this->assertEquals(50.0, round((float) $user->fresh()->balance, 2));
    }

    public function test_checkout_with_manual_gateway_creates_pending_invoice(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Database\Seeders\CoreDataSeeder::class);

        $customer = User::where('email', 'customer@senddesk.test')->first();
        $gateway = \App\Models\PaymentGateway::where('driver', 'manual')->first();

        $this->actingAs($customer)
            ->post(route('payments.checkout'), ['amount' => 20, 'gateway_id' => $gateway->id])
            ->assertRedirect();

        $this->assertDatabaseHas('invoices', [
            'user_id' => $customer->id, 'status' => 'pending', 'credit_amount' => 20,
        ]);
    }
}
