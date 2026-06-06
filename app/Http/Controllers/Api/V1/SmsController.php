<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Services\Sms\CampaignService;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function send(Request $request, CampaignService $service)
    {
        $data = $request->validate([
            'to' => ['required'],            // string or array of numbers
            'message' => ['required', 'string', 'max:2000'],
            'from' => ['nullable', 'string', 'max:32'],
            'type' => ['nullable', 'in:plain,voice,mms,whatsapp'],
            'media_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $type = $data['type'] ?? 'plain';
        $user = $request->user();

        $plan = $user->activePlan();
        if ($plan && ! $plan->allowsType($type)) {
            return response()->json(['error' => 'Your plan does not allow this message type.'], 422);
        }

        $numbers = is_array($data['to'])
            ? $data['to']
            : preg_split('/[\s,;]+/', (string) $data['to'], -1, PREG_SPLIT_NO_EMPTY);

        if (empty($numbers)) {
            return response()->json(['error' => 'No valid recipients.'], 422);
        }

        $campaign = Campaign::create([
            'user_id' => $user->accountOwnerId(),
            'name' => 'API send '.now()->format('Y-m-d H:i:s'),
            'type' => $type,
            'body' => $data['message'],
            'from' => $data['from'] ?? null,
            'sender_id' => $data['from'] ?? null,
            'media_url' => $data['media_url'] ?? null,
            'status' => Campaign::STATUS_QUEUING,
            'speed_limit' => $plan?->speed_limit ?? 60,
        ]);

        $result = $service->buildAndQueue(
            $campaign,
            array_map(fn ($n) => ['phone' => $n, 'context' => []], $numbers)
        );

        return response()->json([
            'campaign_id' => $campaign->id,
            'queued' => $result['queued'],
            'blocked' => $result['blocked'],
            'duplicates' => $result['duplicates'],
        ], 202);
    }
}
