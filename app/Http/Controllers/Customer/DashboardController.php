<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $ownerId = $user->accountOwnerId();

        // Cache the dashboard aggregates briefly for performance.
        $stats = Cache::remember("dash:customer:{$ownerId}", 30, function () use ($ownerId) {
            $base = Message::where('user_id', $ownerId)->where('direction', 'outbound');
            return [
                'sent' => (clone $base)->whereIn('status', ['sent', 'delivered', 'undelivered'])->count(),
                'delivered' => (clone $base)->where('status', 'delivered')->count(),
                'failed' => (clone $base)->whereIn('status', ['failed', 'rejected'])->count(),
                'contacts' => Contact::where('user_id', $ownerId)->count(),
                'campaigns' => Campaign::where('user_id', $ownerId)->count(),
            ];
        });

        $recent = Message::where('user_id', $ownerId)
            ->where('direction', 'outbound')
            ->latest()->limit(10)->get();

        $chart = $this->last7Days($ownerId);

        return view('customer.dashboard', compact('stats', 'recent', 'user', 'chart'));
    }

    /** Daily outbound counts for the last 7 days (labels + values). */
    private function last7Days(int $ownerId): array
    {
        $rows = Message::where('user_id', $ownerId)
            ->where('direction', 'outbound')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as d, count(*) as c')
            ->groupBy('d')->pluck('c', 'd');

        $labels = [];
        $values = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $labels[] = now()->subDays($i)->format('M j');
            $values[] = (int) ($rows[$day] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
