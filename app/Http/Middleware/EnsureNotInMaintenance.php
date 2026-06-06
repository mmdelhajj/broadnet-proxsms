<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotInMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Setting::get('maintenance_mode', '0') !== '1') {
            return $next($request);
        }

        // Admins always pass.
        if ($request->user()?->isAdmin()) {
            return $next($request);
        }

        // Secret-key bypass: ?secret=... unlocks the session.
        $secret = Setting::get('maintenance_secret');
        if ($secret) {
            if ($request->query('secret') === $secret) {
                $request->session()->put('maintenance_bypass', true);
            }
            if ($request->session()->get('maintenance_bypass')) {
                return $next($request);
            }
        }

        return response()->view('maintenance', [], 503);
    }
}
