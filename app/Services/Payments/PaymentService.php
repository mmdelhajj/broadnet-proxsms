<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\TaxCalculator;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        protected TaxCalculator $tax,
        protected BillingService $billing,
    ) {}

    /**
     * Create a pending invoice for a credit purchase. `credit_amount` is what the
     * customer's balance gains; the invoice total adds tax on top server-side.
     */
    public function createCreditInvoice(User $user, float $creditAmount, string $gateway): Invoice
    {
        $b = $this->tax->breakdown($creditAmount);

        return Invoice::create([
            'number' => Invoice::generateNumber(),
            'user_id' => $user->accountOwnerId(),
            'description' => 'Credit purchase: '.number_format($creditAmount, 2),
            'subtotal' => $b['subtotal'],
            'tax_percent' => $b['tax_percent'],
            'tax' => $b['tax'],
            'total' => $b['total'],
            'currency' => $user->accountOwner()->currency,
            'credit_amount' => $creditAmount,
            'status' => 'pending',
            'gateway' => $gateway,
        ]);
    }

    /**
     * Mark an invoice paid exactly once and credit the customer's balance.
     * Idempotent: a second call for an already-paid invoice is a no-op.
     */
    public function markPaid(Invoice $invoice, ?string $reference = null): bool
    {
        return DB::transaction(function () use ($invoice, $reference) {
            /** @var Invoice $fresh */
            $fresh = Invoice::query()->lockForUpdate()->find($invoice->id);
            if (! $fresh || $fresh->status === 'paid') {
                return false;
            }

            $fresh->update([
                'status' => 'paid',
                'paid_at' => now(),
                'gateway_reference' => $reference ?? $fresh->gateway_reference,
            ]);

            $this->billing->topUp(
                $fresh->user,
                (float) $fresh->credit_amount,
                "Invoice {$fresh->number} ({$fresh->gateway})",
                $fresh
            );

            return true;
        });
    }
}
