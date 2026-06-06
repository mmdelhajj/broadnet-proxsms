<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialLoginController extends Controller
{
    private const PROVIDERS = ['google', 'facebook', 'github', 'twitter'];

    public function redirect(string $provider)
    {
        $this->ensureConfigured($provider);
        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider)
    {
        $this->ensureConfigured($provider);

        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => 'Social login failed.']);
        }

        $email = $social->getEmail();
        if (! $email) {
            return redirect()->route('login')->withErrors(['email' => 'This provider did not share an email.']);
        }

        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $plan = Plan::where('is_active', true)->orderBy('price')->first();
            $user->fill([
                'name' => $social->getName() ?: Str::before($email, '@'),
                'password' => bcrypt(Str::random(32)),
                'status' => 'active',
                'plan_id' => $plan?->id,
                'balance' => $plan?->included_credits ?? 0,
                'email_verified_at' => now(),
            ])->save();
            $user->assignRole('customer');
        }

        Auth::login($user, true);

        return redirect()->route('home');
    }

    private function ensureConfigured(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        abort_unless(config("services.{$provider}.client_id"), 404, ucfirst($provider).' login is not configured.');
    }
}
