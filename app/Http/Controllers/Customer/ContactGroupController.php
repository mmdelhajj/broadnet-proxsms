<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ContactGroup;
use Illuminate\Http\Request;

class ContactGroupController extends Controller
{
    public function index(Request $request)
    {
        $groups = ContactGroup::forAccount($request->user())
            ->withCount('contacts')->latest()->paginate(20);

        return view('customer.groups.index', compact('groups'));
    }

    public function create()
    {
        return view('customer.groups.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'custom_fields' => ['nullable', 'string', 'max:500'],
            'optin_keyword' => ['nullable', 'string', 'max:32'],
            'optout_keyword' => ['nullable', 'string', 'max:32'],
            'public_subscribe' => ['nullable', 'boolean'],
        ]);

        $fields = array_values(array_filter(array_map(
            'trim',
            preg_split('/[,\n]+/', $data['custom_fields'] ?? '')
        )));

        ContactGroup::create([
            'user_id' => $request->user()->accountOwnerId(),
            'name' => $data['name'],
            'custom_fields' => $fields,
            'optin_keyword' => $data['optin_keyword'] ?? null,
            'optout_keyword' => $data['optout_keyword'] ?? null,
            'public_subscribe' => $request->boolean('public_subscribe'),
        ]);

        return redirect()->route('groups.index')->with('status', 'Group created.');
    }

    public function edit(Request $request, ContactGroup $group)
    {
        $this->authorize('update', $group);
        return view('customer.groups.edit', compact('group'));
    }

    public function update(Request $request, ContactGroup $group)
    {
        $this->authorize('update', $group);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'custom_fields' => ['nullable', 'string', 'max:500'],
            'optin_keyword' => ['nullable', 'string', 'max:32'],
            'optout_keyword' => ['nullable', 'string', 'max:32'],
            'public_subscribe' => ['nullable', 'boolean'],
        ]);

        $fields = array_values(array_filter(array_map(
            'trim',
            preg_split('/[,\n]+/', $data['custom_fields'] ?? '')
        )));

        $group->update([
            'name' => $data['name'],
            'custom_fields' => $fields,
            'optin_keyword' => $data['optin_keyword'] ?? null,
            'optout_keyword' => $data['optout_keyword'] ?? null,
            'public_subscribe' => $request->boolean('public_subscribe'),
        ]);

        return redirect()->route('groups.index')->with('status', 'Group updated.');
    }

    public function destroy(Request $request, ContactGroup $group)
    {
        $this->authorize('delete', $group);
        $group->delete();

        return redirect()->route('groups.index')->with('status', 'Group deleted.');
    }
}
