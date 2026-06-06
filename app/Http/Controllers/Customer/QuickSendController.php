<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Services\Sms\CampaignService;
use Illuminate\Http\Request;

class QuickSendController extends Controller
{
    public function create(Request $request)
    {
        $owner = $request->user()->accountOwner();
        $senderIds = $owner->senderIds()->where('status', 'approved')->get();

        return view('customer.quicksend', compact('senderIds'));
    }

    public function store(Request $request, CampaignService $service)
    {
        $data = $request->validate([
            'numbers' => ['required', 'string', 'max:100000'],
            'sender_id' => ['nullable', 'string', 'max:32'],
            'type' => ['required', 'in:plain,voice,mms,whatsapp'],
            'body' => ['required', 'string', 'max:2000'],
            'media_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $user = $request->user();
        $plan = $user->activePlan();
        if ($plan && ! $plan->allowsType($data['type'])) {
            return back()->withInput()->withErrors(['type' => 'Your plan does not allow this message type.']);
        }
        if ($plan && $plan->dlt_required && ! $request->filled('dlt_template_id')) {
            return back()->withInput()->withErrors(['dlt_template_id' => 'A DLT template ID is required for your plan.']);
        }

        // Split on comma / newline / semicolon / spaces.
        $numbers = preg_split('/[\s,;]+/', $data['numbers'], -1, PREG_SPLIT_NO_EMPTY);

        $campaign = Campaign::create([
            'user_id' => $user->accountOwnerId(),
            'name' => 'Quick send '.now()->format('Y-m-d H:i'),
            'type' => $data['type'],
            'body' => $data['body'],
            'sender_id' => $data['sender_id'] ?? null,
            'media_url' => $data['media_url'] ?? null,
            'status' => Campaign::STATUS_QUEUING,
            'speed_limit' => $plan?->speed_limit ?? 60,
        ]);

        $result = $service->buildAndQueue(
            $campaign,
            array_map(fn ($n) => ['phone' => $n, 'context' => []], $numbers)
        );

        return redirect()->route('campaigns.show', $campaign)
            ->with('status', "Queued {$result['queued']} message(s); {$result['blocked']} blacklisted, {$result['duplicates']} duplicate(s) skipped.");
    }
}
