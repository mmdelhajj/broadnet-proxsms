<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }
        // Admins may also browse the customer portal; pure admins without a
        // customer context are redirected to their dashboard.
        if ($user->isAdmin() && ! $user->hasRole(['customer', 'sub-account'])) {
            return redirect()->route('admin.dashboard');
        }
        return $next($request);
    }
}
