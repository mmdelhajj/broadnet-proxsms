<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PhoneNumberController extends Controller
{
    public function index(Request $request)
    {
        $numbers = PhoneNumber::forAccount($request->user())->latest()->paginate(20);
        return view('customer.numbers.index', compact('numbers'));
    }

    public function store(Request $request)
    {
        $ownerId = $request->user()->accountOwnerId();
        $data = $request->validate([
            'number' => ['required', 'string', 'max:32',
                Rule::unique('phone_numbers')->where(fn ($q) => $q->where('user_id', $ownerId))],
            'country' => ['nullable', 'string', 'size:2'],
            'no_expiry' => ['nullable', 'boolean'],
        ]);

        PhoneNumber::create([
            'user_id' => $ownerId,
            'number' => $data['number'],
            'country' => $data['country'] ?? null,
            'no_expiry' => $request->boolean('no_expiry', true),
            'status' => 'active',
        ]);

        return back()->with('status', 'Number added.');
    }

    public function destroy(Request $request, PhoneNumber $number)
    {
        abort_unless((int) $number->user_id === (int) $request->user()->accountOwnerId(), 403);
        $number->delete();
        return back()->with('status', 'Number removed.');
    }
}
