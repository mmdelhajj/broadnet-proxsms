<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->where('is_admin', false)
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            }))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        // Never allow deleting admins via bulk action.
        $count = User::whereIn('id', $data['ids'])->where('is_admin', false)->delete();

        return back()->with('status', "Deleted {$count} customer(s).");
    }

    public function show(User $user)
    {
        $user->loadCount(['campaigns', 'contacts', 'messages']);
        return view('admin.users.show', compact('user'));
    }

    public function suspend(User $user)
    {
        $user->update(['status' => 'suspended']);
        return back()->with('status', 'User suspended.');
    }

    public function activate(User $user)
    {
        $user->update(['status' => 'active']);
        return back()->with('status', 'User activated.');
    }

    public function credit(Request $request, User $user, BillingService $billing)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:-100000', 'max:100000'],
            'note' => ['nullable', 'string', 'max:190'],
        ]);

        $amount = (float) $data['amount'];
        if ($amount >= 0) {
            $billing->topUp($user, $amount, $data['note'] ?: 'Admin credit');
        } else {
            $billing->charge($user, abs($amount), $data['note'] ?: 'Admin debit');
        }

        return back()->with('status', 'Balance adjusted.');
    }
}
