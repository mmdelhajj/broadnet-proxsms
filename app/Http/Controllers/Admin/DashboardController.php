<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Message;
use App\Models\SmsGateway;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $stats = Cache::remember('dash:admin', 30, function () {
            return [
                'customers' => User::where('is_admin', false)->count(),
                'messages' => Message::where('direction', 'outbound')->count(),
                'delivered' => Message::where('status', 'delivered')->count(),
                'campaigns' => Campaign::count(),
                'gateways' => SmsGateway::where('is_active', true)->count(),
                'revenue' => (float) \App\Models\Transaction::where('type', 'topup')->sum('amount'),
            ];
        });

        $recentCustomers = User::where('is_admin', false)->latest()->limit(10)->get();

        return view('admin.dashboard', compact('stats', 'recentCustomers'));
    }
}
