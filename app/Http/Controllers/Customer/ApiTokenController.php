<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function index(Request $request)
    {
        $tokens = $request->user()->tokens()->latest()->get();
        return view('customer.api.index', compact('tokens'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        // Token is shown once; only its hash is stored.
        $token = $request->user()->createToken($data['name'])->plainTextToken;

        return back()->with('new_token', $token)
            ->with('status', 'Token created. Copy it now — it will not be shown again.');
    }

    public function destroy(Request $request, $tokenId)
    {
        $request->user()->tokens()->where('id', $tokenId)->delete();
        return back()->with('status', 'Token revoked.');
    }
}
