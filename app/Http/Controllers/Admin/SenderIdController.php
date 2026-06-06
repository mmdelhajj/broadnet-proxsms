<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SenderId;
use App\Services\Sms\SenderIdProvider;
use Illuminate\Http\Request;

class SenderIdController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('status');

        $senderIds = SenderId::with('user', 'gateway')
            ->when($filter, fn ($q) => $q->where('status', $filter))
            ->orderByRaw("CASE status
                WHEN 'pending' THEN 0
                WHEN 'provider_pending' THEN 1
                WHEN 'provider_rejected' THEN 2
                WHEN 'approved' THEN 3
                WHEN 'rejected' THEN 4
                ELSE 5 END")
            ->latest()
            ->paginate(25)->withQueryString();

        $pendingCount = SenderId::whereIn('status', ['pending'])->count();
        $awaitingCount = SenderId::where('status', 'provider_pending')->count();

        return view('admin.sender_ids.index', compact('senderIds', 'filter', 'pendingCount', 'awaitingCount'));
    }

    /**
     * Admin approves. If the platform requires provider registration, submit to
     * Broadnet and await them; otherwise (e.g. Broadnet accepts any alphanumeric
     * sender) the sender is usable immediately.
     */
    public function approve(SenderId $senderId, SenderIdProvider $provider)
    {
        if (\App\Models\Setting::get('sender_require_provider_approval', '0') === '1') {
            $provider->submit($senderId);
            return back()->with('status',
                "“{$senderId->sender_id}” approved and submitted to the provider. Awaiting provider acceptance.");
        }

        $senderId->update(['status' => SenderId::APPROVED]);

        return back()->with('status', "“{$senderId->sender_id}” approved and ready to use.");
    }

    public function reject(SenderId $senderId)
    {
        $senderId->update(['status' => SenderId::REJECTED]);
        return back()->with('status', "“{$senderId->sender_id}” rejected.");
    }

    /** Test-send to verify the provider has accepted the sender. */
    public function verify(SenderId $senderId, SenderIdProvider $provider)
    {
        $result = $provider->verify($senderId);

        return $result['ok']
            ? back()->with('status', $result['message'])
            : back()->withErrors(['verify' => $result['message']]);
    }

    /** Manually record the provider's decision (when they confirm by email). */
    public function providerApproved(SenderId $senderId)
    {
        $senderId->update(['status' => SenderId::APPROVED]);
        return back()->with('status', "“{$senderId->sender_id}” marked as Broadnet-approved.");
    }

    public function providerRejected(SenderId $senderId)
    {
        $senderId->update(['status' => SenderId::PROVIDER_REJECTED]);
        return back()->with('status', "“{$senderId->sender_id}” marked as Broadnet-rejected.");
    }

    public function block(SenderId $senderId)
    {
        $senderId->update(['status' => SenderId::BLOCKED]);
        return back()->with('status', "“{$senderId->sender_id}” blocked.");
    }

    public function destroy(SenderId $senderId)
    {
        $senderId->delete();
        return back()->with('status', 'Sender ID removed.');
    }
}
