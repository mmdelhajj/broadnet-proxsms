<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();
        $owner = $user->accountOwner();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'balance' => (float) $owner->balance,
            'currency' => $owner->currency,
            'plan' => $owner->plan?->name,
        ]);
    }

    public function balance(Request $request)
    {
        $owner = $request->user()->accountOwner();
        return response()->json([
            'balance' => (float) $owner->balance,
            'currency' => $owner->currency,
        ]);
    }
}
