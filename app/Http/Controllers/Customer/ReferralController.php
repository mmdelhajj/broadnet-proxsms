<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ReferralReward;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferralController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user()->accountOwner();

        // Ensure the account has a referral code.
        if (! $owner->referral_code) {
            $owner->update(['referral_code' => strtoupper(\Illuminate\Support\Str::random(8))]);
        }

        $referred = User::where('referred_by', $owner->id)->latest()->get();
        $rewards = ReferralReward::where('referrer_id', $owner->id)->sum('amount');
        $link = route('register').'?ref='.$owner->referral_code;

        return view('customer.referrals', [
            'owner' => $owner, 'referred' => $referred, 'rewards' => $rewards, 'link' => $link,
        ]);
    }

    /** Move wallet rewards into sendable SMS balance. */
    public function redeem(Request $request, BillingService $billing)
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01']]);
        $owner = $request->user()->accountOwner();

        $ok = DB::transaction(function () use ($owner, $data, $billing) {
            $fresh = User::query()->lockForUpdate()->find($owner->id);
            if ((float) $fresh->wallet_balance < (float) $data['amount']) {
                return false;
            }
            $fresh->decrement('wallet_balance', (float) $data['amount']);
            $billing->topUp($fresh, (float) $data['amount'], 'Referral wallet redemption');
            return true;
        });

        return $ok
            ? back()->with('status', 'Redeemed to SMS balance.')
            : back()->withErrors(['amount' => 'Insufficient wallet balance.']);
    }
}
