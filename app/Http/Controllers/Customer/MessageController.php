<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'direction' => ['nullable', 'in:outbound,inbound'],
            'type' => ['nullable', 'in:plain,voice,mms,whatsapp'],
            'status' => ['nullable', 'string', 'max:16'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $messages = Message::forAccount($request->user())
            ->when($data['direction'] ?? null, fn ($q, $v) => $q->where('direction', $v))
            ->when($data['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest()->paginate(30)->withQueryString();

        return view('customer.history', compact('messages'));
    }
}
