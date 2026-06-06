<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user)
    {
        // Never impersonate another admin; remember who we are.
        abort_if($user->isAdmin(), 403, 'Cannot impersonate an admin.');

        $request->session()->put('impersonator_id', $request->user()->id);
        // 2FA already satisfied by the admin session.
        $request->session()->put('2fa_passed', true);
        Auth::login($user);

        return redirect()->route('dashboard')->with('status', "You are now viewing as {$user->name}.");
    }

    public function stop(Request $request)
    {
        $adminId = $request->session()->pull('impersonator_id');
        if ($adminId) {
            Auth::loginUsingId($adminId);
        }

        return redirect()->route('admin.dashboard')->with('status', 'Returned to your admin account.');
    }

    /**
     * Generate a short-lived signed login link for a customer. Open it in an
     * incognito window / another browser to be logged in as the customer there
     * WITHOUT touching the admin session in your main window.
     */
    public function generateLink(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403, 'Cannot generate a link for an admin.');

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'admin.loginAs', now()->addMinutes(15), ['user' => $user->id]
        );

        return back()->with('login_link', $url)
            ->with('status', 'Login link generated (valid 15 minutes). Open it in an incognito window.');
    }

    /** The signed link target — logs the visitor in as the customer. */
    public function loginAs(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403);

        Auth::login($user);
        $request->session()->put('2fa_passed', true); // link issued by an admin

        return redirect()->route('dashboard')->with('status', 'Logged in as '.$user->name.'.');
    }
}
