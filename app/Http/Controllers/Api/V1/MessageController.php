<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $messages = Message::forAccount($request->user())
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('direction'), fn ($q, $v) => $q->where('direction', $v))
            ->latest()->paginate(min(100, (int) $request->query('per_page', 25)));

        return response()->json([
            'data' => $messages->getCollection()->map(fn ($m) => [
                'id' => $m->id,
                'to' => $m->to,
                'from' => $m->from,
                'type' => $m->type,
                'status' => $m->status,
                'segments' => $m->segments,
                'cost' => (float) $m->cost,
                'created_at' => $m->created_at->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function show(Request $request, Message $message)
    {
        abort_unless((int) $message->user_id === (int) $request->user()->accountOwnerId(), 403);

        return response()->json([
            'id' => $message->id,
            'to' => $message->to,
            'status' => $message->status,
            'segments' => $message->segments,
            'cost' => (float) $message->cost,
            'provider_message_id' => $message->provider_message_id,
            'created_at' => $message->created_at->toIso8601String(),
        ]);
    }
}
