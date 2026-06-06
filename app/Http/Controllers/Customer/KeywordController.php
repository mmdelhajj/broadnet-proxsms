<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KeywordController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user()->accountOwner();
        $keywords = Keyword::forAccount($request->user())->latest()->paginate(20);
        $groups = $owner->contactGroups()->get();
        return view('customer.keywords.index', compact('keywords', 'groups'));
    }

    public function store(Request $request)
    {
        $ownerId = $request->user()->accountOwnerId();
        $data = $request->validate([
            'keyword' => ['required', 'string', 'max:64',
                Rule::unique('keywords')->where(fn ($q) => $q->where('user_id', $ownerId))],
            'type' => ['required', 'in:optin,optout'],
            'group_id' => ['nullable', 'integer'],
            'response' => ['nullable', 'string', 'max:320'],
        ]);

        Keyword::create([
            'user_id' => $ownerId,
            'keyword' => strtoupper(trim($data['keyword'])),
            'type' => $data['type'],
            'group_id' => $data['group_id'] ?? null,
            'response' => $data['response'] ?? null,
        ]);

        return back()->with('status', 'Keyword created.');
    }

    public function destroy(Request $request, Keyword $keyword)
    {
        abort_unless((int) $keyword->user_id === (int) $request->user()->accountOwnerId(), 403);
        $keyword->delete();
        return back()->with('status', 'Keyword removed.');
    }
}
