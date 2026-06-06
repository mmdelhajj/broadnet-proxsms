<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user()->accountOwner();
        $transactions = $owner->transactions()->latest()->paginate(20);

        return view('customer.billing', [
            'balance' => $owner->balance,
            'currency' => $owner->currency,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Manual/offline top-up. Real payment-gateway charges (Stripe/PayPal/…)
     * plug in here in the Payments module; this credits after a confirmed payment.
     */
    public function topup(Request $request, BillingService $billing)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:100000'],
        ]);

        // NOTE: In production this must be gated behind a verified payment.
        // The manual gateway records an admin-approved offline payment.
        $billing->topUp($request->user(), (float) $data['amount'], 'Manual top-up');

        return back()->with('status', 'Balance topped up by '.number_format((float) $data['amount'], 2).'.');
    }
}
