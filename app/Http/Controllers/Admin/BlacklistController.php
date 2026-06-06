<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blacklist;
use App\Services\Sms\CampaignService;
use Illuminate\Http\Request;

class BlacklistController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $entries = Blacklist::query()
            ->when($search !== '', fn ($q) => $q->where('phone', 'like', "%{$search}%"))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.blacklist.index', compact('entries', 'search'));
    }

    public function store(Request $request, CampaignService $svc)
    {
        $data = $request->validate([
            'phones' => ['required', 'string', 'max:100000'],
            'reason' => ['nullable', 'string', 'max:190'],
        ]);

        $numbers = preg_split('/[\s,;]+/', $data['phones'], -1, PREG_SPLIT_NO_EMPTY);
        $count = 0;
        foreach ($numbers as $n) {
            $phone = $svc->normalise($n);
            if ($phone === '') {
                continue;
            }
            Blacklist::updateOrCreate(
                ['user_id' => null, 'phone' => $phone],
                ['reason' => $data['reason'] ?? null]
            );
            $count++;
        }

        return back()->with('status', "Added {$count} number(s) to the global blacklist.");
    }

    public function destroy(Blacklist $blacklist)
    {
        $blacklist->delete();
        return back()->with('status', 'Removed from blacklist.');
    }
}
