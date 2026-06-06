<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::latest()->paginate(20);
        return view('admin.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('admin.plans.create');
    }

    public function store(Request $request)
    {
        Plan::create($this->validateData($request));
        return redirect()->route('admin.plans.index')->with('status', 'Plan created.');
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.edit', compact('plan'));
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->validateData($request));
        return redirect()->route('admin.plans.index')->with('status', 'Plan updated.');
    }

    public function destroy(Plan $plan)
    {
        $plan->delete();
        return back()->with('status', 'Plan deleted.');
    }

    private function validateData(Request $request): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', 'in:monthly,yearly,onetime'],
            'included_credits' => ['required', 'numeric', 'min:0'],
            'speed_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'sender_id_limit' => ['required', 'integer', 'min:0', 'max:1000'],
            'allowed_sms_types' => ['nullable', 'array'],
            'is_popular' => ['nullable', 'boolean'],
            'no_expiry' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'dlt_required' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => $v['name'],
            'description' => $v['description'] ?? null,
            'price' => $v['price'],
            'billing_cycle' => $v['billing_cycle'],
            'included_credits' => $v['included_credits'],
            'speed_limit' => $v['speed_limit'],
            'sender_id_limit' => $v['sender_id_limit'],
            'allowed_sms_types' => $v['allowed_sms_types'] ?? ['plain'],
            'is_popular' => $request->boolean('is_popular'),
            'no_expiry' => $request->boolean('no_expiry'),
            'is_active' => $request->boolean('is_active'),
            'dlt_required' => $request->boolean('dlt_required'),
        ];
    }
}
