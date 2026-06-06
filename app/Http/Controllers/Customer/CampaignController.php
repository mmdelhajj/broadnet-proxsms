<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Jobs\DispatchCampaignJob;
use App\Models\Campaign;
use App\Models\ContactGroup;
use App\Models\Message;
use App\Services\Sms\CampaignService;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function index(Request $request)
    {
        $campaigns = Campaign::forAccount($request->user())
            ->latest()->paginate(15);

        return view('customer.campaigns.index', compact('campaigns'));
    }

    public function create(Request $request)
    {
        $owner = $request->user()->accountOwner();
        $groups = $owner->contactGroups()->withCount('contacts')->get();
        $senderIds = $owner->senderIds()->where('status', 'approved')->get();

        return view('customer.campaigns.create', compact('groups', 'senderIds'));
    }

    public function store(Request $request, CampaignService $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:plain,voice,mms,whatsapp'],
            'body' => ['required', 'string', 'max:2000'],
            'sender_id' => ['nullable', 'string', 'max:32'],
            'media_url' => ['nullable', 'url', 'max:2048'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer'],
            'numbers' => ['nullable', 'string', 'max:100000'],
            'append_unsubscribe' => ['nullable', 'boolean'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $user = $request->user();
        $plan = $user->activePlan();
        if ($plan && ! $plan->allowsType($data['type'])) {
            return back()->withInput()->withErrors(['type' => 'Your plan does not allow this message type.']);
        }
        // India DLT compliance: a DLT template id is required when the plan mandates it.
        if ($plan && $plan->dlt_required && ! $request->filled('dlt_template_id')) {
            return back()->withInput()->withErrors(['dlt_template_id' => 'A DLT template ID is required for your plan.']);
        }
        if (empty($data['group_ids']) && empty($data['numbers'])) {
            return back()->withInput()->withErrors(['group_ids' => 'Pick at least one group or paste numbers.']);
        }

        $campaign = Campaign::create([
            'user_id' => $user->accountOwnerId(),
            'name' => $data['name'],
            'type' => $data['type'],
            'body' => $data['body'],
            'sender_id' => $data['sender_id'] ?? null,
            'media_url' => $data['media_url'] ?? null,
            'append_unsubscribe' => $request->boolean('append_unsubscribe'),
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'status' => Campaign::STATUS_QUEUING,
            'speed_limit' => $plan?->speed_limit ?? 60,
        ]);

        // Build the recipient list (groups' contacts carry merge-tag context).
        $recipients = [];

        if (! empty($data['group_ids'])) {
            // Ownership-scoped: only this account's groups are eligible (no IDOR).
            $groups = ContactGroup::forAccount($user)->whereIn('id', $data['group_ids'])->get();
            foreach ($groups as $group) {
                $group->contacts()->where('subscribed', true)->chunk(1000, function ($contacts) use (&$recipients) {
                    foreach ($contacts as $c) {
                        $recipients[] = ['phone' => $c->phone, 'context' => $c->tagContext()];
                    }
                });
            }
        }

        if (! empty($data['numbers'])) {
            foreach (preg_split('/[\s,;]+/', $data['numbers'], -1, PREG_SPLIT_NO_EMPTY) as $n) {
                $recipients[] = ['phone' => $n, 'context' => []];
            }
        }

        $result = $service->buildAndQueue($campaign, $recipients);

        $msg = $campaign->scheduled_at
            ? "Scheduled {$result['queued']} message(s) for {$campaign->scheduled_at->toDayDateTimeString()}."
            : "Queued {$result['queued']} message(s); {$result['blocked']} blacklisted, {$result['duplicates']} duplicate(s) skipped.";

        return redirect()->route('campaigns.show', $campaign)->with('status', $msg);
    }

    public function show(Request $request, Campaign $campaign)
    {
        $this->authorize('view', $campaign);

        $messages = $campaign->messages()->latest()->paginate(25);

        return view('customer.campaigns.show', compact('campaign', 'messages'));
    }

    public function pause(Request $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);

        if (in_array($campaign->status, [Campaign::STATUS_QUEUED, Campaign::STATUS_SENDING], true)) {
            $campaign->update(['status' => Campaign::STATUS_PAUSED]);
        }

        return back()->with('status', 'Campaign paused.');
    }

    public function resume(Request $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);

        if ($campaign->isPaused()) {
            $campaign->update(['status' => Campaign::STATUS_QUEUED]);
            DispatchCampaignJob::dispatch($campaign->id);
        }

        return back()->with('status', 'Campaign resumed.');
    }

    public function resend(Request $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);

        // Re-queue failed/undelivered messages only.
        $count = Message::where('campaign_id', $campaign->id)
            ->whereIn('status', [Message::STATUS_FAILED, Message::STATUS_UNDELIVERED])
            ->update(['status' => Message::STATUS_QUEUED, 'error' => null]);

        if ($count > 0) {
            $campaign->update(['status' => Campaign::STATUS_QUEUED]);
            DispatchCampaignJob::dispatch($campaign->id);
        }

        return back()->with('status', "Re-queued {$count} message(s).");
    }

    public function destroy(Request $request, Campaign $campaign)
    {
        $this->authorize('delete', $campaign);
        $campaign->delete();

        return redirect()->route('campaigns.index')->with('status', 'Campaign deleted.');
    }
}
