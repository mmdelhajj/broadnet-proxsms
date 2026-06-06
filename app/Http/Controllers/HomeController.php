<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Route a freshly-authenticated user to the right portal. */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->accountOwner()->status === 'suspended') {
            auth()->logout();
            return redirect()->route('login');
        }

        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('dashboard');
    }
}
