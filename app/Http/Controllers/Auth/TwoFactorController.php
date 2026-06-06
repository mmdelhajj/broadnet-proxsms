<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function __construct(protected Google2FA $google2fa)
    {
        $this->middleware('auth');
    }

    /** Show setup: generate (and stash) a secret + QR. */
    public function setup(Request $request)
    {
        $user = $request->user();

        $secret = $request->session()->get('2fa_pending_secret')
            ?: $this->google2fa->generateSecretKey();
        $request->session()->put('2fa_pending_secret', $secret);

        $issuer = \App\Models\Setting::get('app_name', config('app.name'));
        $otpauth = $this->google2fa->getQRCodeUrl($issuer, $user->email, $secret);

        $qr = $this->qrDataUri($otpauth);

        return view('auth.two-factor.setup', compact('secret', 'otpauth', 'qr', 'user'));
    }

    public function enable(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $secret = $request->session()->get('2fa_pending_secret');

        if (! $secret || ! $this->google2fa->verifyKey($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'Invalid code. Try again.']);
        }

        $request->user()->update([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
        ]);
        $request->session()->forget('2fa_pending_secret');
        $request->session()->put('2fa_passed', true);

        return redirect()->route('home')->with('status', 'Two-factor authentication enabled.');
    }

    public function disable(Request $request)
    {
        $request->user()->update(['two_factor_enabled' => false, 'two_factor_secret' => null]);
        return back()->with('status', 'Two-factor authentication disabled.');
    }

    /** Login challenge shown after password auth when 2FA is enabled. */
    public function challenge()
    {
        return view('auth.two-factor.challenge');
    }

    public function verifyChallenge(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();

        if (! $user->two_factor_secret || ! $this->google2fa->verifyKey($user->two_factor_secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'Invalid code.']);
        }

        $request->session()->put('2fa_passed', true);

        return redirect()->intended(route('home'));
    }

    private function qrDataUri(string $otpauth): ?string
    {
        try {
            $qr = new \Endroid\QrCode\QrCode($otpauth);
            return (new \Endroid\QrCode\Writer\PngWriter())->write($qr)->getDataUri();
        } catch (\Throwable) {
            return null; // view falls back to showing the secret manually
        }
    }
}
