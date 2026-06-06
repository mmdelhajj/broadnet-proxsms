<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Automation;
use Illuminate\Http\Request;

class AutomationController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user()->accountOwner();
        $automations = Automation::forAccount($request->user())->latest()->paginate(20);
        $groups = $owner->contactGroups()->get();
        return view('customer.automations.index', compact('automations', 'groups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'group_id' => ['required', 'integer'],
            'date_field' => ['required', 'string', 'max:64'],
            'body' => ['required', 'string', 'max:2000'],
            'sender_id' => ['nullable', 'string', 'max:32'],
        ]);

        // Ownership-scoped group check.
        $group = \App\Models\ContactGroup::forAccount($request->user())->findOrFail($data['group_id']);

        Automation::create([
            'user_id' => $request->user()->accountOwnerId(),
            'name' => $data['name'],
            'trigger' => 'birthday',
            'group_id' => $group->id,
            'date_field' => $data['date_field'],
            'body' => $data['body'],
            'sender_id' => $data['sender_id'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Automation created.');
    }

    public function destroy(Request $request, Automation $automation)
    {
        abort_unless((int) $automation->user_id === (int) $request->user()->accountOwnerId(), 403);
        $automation->delete();
        return back()->with('status', 'Automation removed.');
    }
}
