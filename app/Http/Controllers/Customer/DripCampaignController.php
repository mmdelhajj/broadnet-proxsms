<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ContactGroup;
use App\Models\DripCampaign;
use App\Models\DripEnrollment;
use Illuminate\Http\Request;

class DripCampaignController extends Controller
{
    public function index(Request $request)
    {
        $drips = DripCampaign::forAccount($request->user())
            ->withCount('steps', 'enrollments')->latest()->paginate(15);

        return view('customer.drips.index', compact('drips'));
    }

    public function create(Request $request)
    {
        $groups = $request->user()->accountOwner()->contactGroups()->withCount('contacts')->get();
        return view('customer.drips.create', compact('groups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'group_id' => ['required', 'integer'],
            'sender_id' => ['nullable', 'string', 'max:32'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.body' => ['required', 'string', 'max:2000'],
            'steps.*.delay_minutes' => ['required', 'integer', 'min:0'],
        ]);

        $group = ContactGroup::forAccount($request->user())->findOrFail($data['group_id']);

        $drip = DripCampaign::create([
            'user_id' => $request->user()->accountOwnerId(),
            'name' => $data['name'],
            'group_id' => $group->id,
            'sender_id' => $data['sender_id'] ?? null,
            'is_active' => true,
        ]);

        foreach (array_values($data['steps']) as $i => $step) {
            $drip->steps()->create([
                'position' => $i,
                'delay_minutes' => (int) $step['delay_minutes'],
                'body' => $step['body'],
            ]);
        }

        $this->enroll($drip, $group);

        return redirect()->route('drips.index')
            ->with('status', "Drip created and {$drip->enrollments()->count()} contact(s) enrolled.");
    }

    public function destroy(Request $request, DripCampaign $drip)
    {
        abort_unless((int) $drip->user_id === (int) $request->user()->accountOwnerId(), 403);
        $drip->delete();
        return back()->with('status', 'Drip campaign deleted.');
    }

    /** Enroll every subscribed contact of the group at step 0. */
    private function enroll(DripCampaign $drip, ContactGroup $group): void
    {
        $firstDelay = (int) ($drip->steps()->where('position', 0)->value('delay_minutes') ?? 0);

        $group->contacts()->where('subscribed', true)->chunkById(500, function ($contacts) use ($drip, $firstDelay) {
            foreach ($contacts as $c) {
                DripEnrollment::firstOrCreate(
                    ['drip_campaign_id' => $drip->id, 'contact_id' => $c->id],
                    ['current_step' => 0, 'next_send_at' => now()->addMinutes($firstDelay), 'status' => 'active']
                );
            }
        });
    }
}
