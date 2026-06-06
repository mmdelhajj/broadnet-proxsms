<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendMessageJob;
use App\Models\Announcement;
use App\Models\Message;
use App\Models\User;
use App\Services\Sms\GatewayManager;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::latest()->paginate(20);
        return view('admin.announcements.index', compact('announcements'));
    }

    public function store(Request $request, GatewayManager $gateways)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:2000'],
            'send_sms' => ['nullable', 'boolean'],
        ]);

        $announcement = Announcement::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'send_sms' => $request->boolean('send_sms'),
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        if ($announcement->send_sms) {
            // Blast announcement to every customer's primary phone (if known).
            User::where('is_admin', false)->whereNotNull('phone')->chunkById(500, function ($users) use ($announcement, $gateways) {
                foreach ($users as $u) {
                    $gw = $gateways->resolveFor($u, 'plain');
                    $msg = Message::create([
                        'user_id' => $u->accountOwnerId(),
                        'gateway_id' => $gw?->id,
                        'direction' => 'outbound', 'type' => 'plain',
                        'to' => $u->phone, 'body' => $announcement->title.': '.$announcement->body,
                        'status' => Message::STATUS_QUEUED, 'segments' => 1,
                    ]);
                    SendMessageJob::dispatch($msg->id);
                }
            });
        }

        return back()->with('status', 'Announcement published.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();
        return back()->with('status', 'Announcement deleted.');
    }
}
