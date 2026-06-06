<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SenderId;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SenderIdController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user()->accountOwner();
        $senderIds = $owner->senderIds()->latest()->paginate(20);

        // Plan-based allowance shown to the customer.
        $limit = (int) ($owner->plan->sender_id_limit ?? 1);
        $used = $owner->senderIds()->count();

        return view('customer.sender_ids.index', compact('senderIds', 'limit', 'used'));
    }

    public function store(Request $request)
    {
        $owner = $request->user()->accountOwner();
        $ownerId = $owner->id;

        // Enforce the plan's Sender ID limit (admin controls it per plan).
        $limit = (int) ($owner->plan->sender_id_limit ?? 1);
        if ($owner->senderIds()->count() >= $limit) {
            return back()->withErrors(['sender_id' =>
                "Your plan allows {$limit} Sender ID(s). Upgrade your plan or remove one first."]);
        }

        $data = $request->validate([
            'sender_id' => [
                'required', 'string', 'max:32',
                Rule::unique('sender_ids')->where(fn ($q) => $q->where('user_id', $ownerId)),
            ],
        ]);

        SenderId::create([
            'user_id' => $ownerId,
            'sender_id' => $data['sender_id'],
            'status' => 'pending', // admin approves
        ]);

        return back()->with('status', 'Sender ID requested. Pending admin approval.');
    }

    public function destroy(Request $request, SenderId $senderId)
    {
        abort_unless((int) $senderId->user_id === (int) $request->user()->accountOwnerId(), 403);
        $senderId->delete();

        return back()->with('status', 'Sender ID removed.');
    }
}
