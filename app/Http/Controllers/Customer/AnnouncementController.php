<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $announcements = Announcement::where('is_published', true)->latest()->paginate(15);

        // Viewing the page clears the unread badge.
        $request->user()->forceFill(['announcements_seen_at' => now()])->save();

        return view('customer.announcements', compact('announcements'));
    }
}
