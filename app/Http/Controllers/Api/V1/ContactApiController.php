<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Services\Sms\CampaignService;
use Illuminate\Http\Request;

class ContactApiController extends Controller
{
    public function index(Request $request)
    {
        $contacts = Contact::forAccount($request->user())
            ->when($request->query('group_id'), fn ($q, $v) => $q->where('group_id', $v))
            ->latest()->paginate(min(100, (int) $request->query('per_page', 25)));

        return response()->json([
            'data' => $contacts->getCollection()->map(fn ($c) => [
                'id' => $c->id, 'phone' => $c->phone, 'first_name' => $c->first_name,
                'last_name' => $c->last_name, 'email' => $c->email, 'group_id' => $c->group_id,
            ]),
            'meta' => ['total' => $contacts->total(), 'last_page' => $contacts->lastPage()],
        ]);
    }

    public function store(Request $request, CampaignService $svc)
    {
        $data = $request->validate([
            'group_id' => ['required', 'integer'],
            'phone' => ['required', 'string', 'max:32'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        // Ownership-scoped group lookup prevents writing into another tenant.
        $group = ContactGroup::forAccount($request->user())->findOrFail($data['group_id']);

        $contact = Contact::updateOrCreate(
            ['group_id' => $group->id, 'phone' => $svc->normalise($data['phone'])],
            [
                'user_id' => $group->user_id,
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'email' => $data['email'] ?? null,
            ]
        );

        return response()->json(['id' => $contact->id, 'phone' => $contact->phone], 201);
    }
}
