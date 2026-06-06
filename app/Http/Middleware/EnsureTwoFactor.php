<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * If a user has 2FA enabled but hasn't passed the challenge this session,
 * force them to the challenge before any portal page.
 */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->two_factor_enabled && ! $request->session()->get('2fa_passed')) {
            return redirect()->route('2fa.challenge');
        }

        return $next($request);
    }
}
