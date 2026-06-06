<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /** Capture a referral code from ?ref= before showing the form. */
    public function showRegistrationForm(\Illuminate\Http\Request $request)
    {
        if ($request->filled('ref')) {
            $request->session()->put('ref', $request->query('ref'));
        }
        return view('auth.register');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @return User
     */
    protected function create(array $data)
    {
        $plan = Plan::where('is_active', true)->orderBy('price')->first();

        // Resolve referrer from the captured code, if any.
        $referrer = null;
        if ($code = session('ref')) {
            $referrer = User::where('referral_code', $code)->where('is_admin', false)->first();
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 'active',
            'currency' => Setting::get('default_currency', 'USD'),
            'timezone' => Setting::get('default_timezone', 'UTC'),
            'plan_id' => $plan?->id,
            // Starter plans grant their included credits as opening balance.
            'balance' => $plan?->included_credits ?? 0,
            'referral_code' => $this->uniqueReferralCode(),
            'referred_by' => $referrer?->id,
        ]);

        $user->assignRole('customer');

        // Reward the referrer once (anti-self-referral + de-dup via unique index).
        if ($referrer && $referrer->id !== $user->id) {
            $reward = (float) Setting::get('referral_reward', 0);
            if ($reward > 0) {
                \App\Models\ReferralReward::firstOrCreate(
                    ['referrer_id' => $referrer->id, 'referred_id' => $user->id],
                    ['amount' => $reward]
                );
                $referrer->increment('wallet_balance', $reward);
            }
        }
        session()->forget('ref');

        try {
            $user->notify(new \App\Notifications\WelcomeNotification());
        } catch (\Throwable) {
            // never block registration on a mail failure
        }

        return $user;
    }

    private function uniqueReferralCode(): string
    {
        do {
            $code = strtoupper(\Illuminate\Support\Str::random(8));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}
