<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;

class CreditTransferController extends Controller
{
    public function store(Request $request, BillingService $billing)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:190'],
        ]);

        $max = (float) Setting::get('max_credit_transfer', 1000);
        if ($data['amount'] > $max) {
            return back()->withErrors(['amount' => "Transfers are limited to {$max} per transaction."]);
        }

        $recipient = User::where('email', $data['email'])->where('is_admin', false)->first();
        if (! $recipient) {
            return back()->withErrors(['email' => 'No customer account with that email.']);
        }

        $feePercent = (float) Setting::get('credit_transfer_fee_percent', 0);
        $fee = round($data['amount'] * $feePercent / 100, 4);

        if (! $billing->transfer($request->user(), $recipient, (float) $data['amount'], $fee, $data['note'] ?? '')) {
            return back()->withErrors(['amount' => 'Transfer failed (insufficient balance or invalid recipient).']);
        }

        return back()->with('status', 'Credits transferred.');
    }
}
