<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsGateway;
use App\Services\Sms\GatewayManager;
use Illuminate\Http\Request;

class GatewayController extends Controller
{
    public function index(GatewayManager $manager)
    {
        $gateways = SmsGateway::latest()->paginate(20);
        return view('admin.gateways.index', [
            'gateways' => $gateways,
            'drivers' => $manager->available(),
        ]);
    }

    public function create(GatewayManager $manager)
    {
        return view('admin.gateways.create', [
            'drivers' => $manager->available(),
            'presets' => config('gateway_presets', []),
        ]);
    }

    public function store(Request $request, GatewayManager $manager)
    {
        $data = $this->validateData($request, $manager);
        SmsGateway::create($data);

        return redirect()->route('admin.gateways.index')->with('status', 'Gateway created.');
    }

    public function edit(SmsGateway $gateway, GatewayManager $manager)
    {
        return view('admin.gateways.edit', [
            'gateway' => $gateway,
            'drivers' => $manager->available(),
        ]);
    }

    public function update(Request $request, SmsGateway $gateway, GatewayManager $manager)
    {
        $data = $this->validateData($request, $manager);
        $gateway->update($data);

        return redirect()->route('admin.gateways.index')->with('status', 'Gateway updated.');
    }

    public function destroy(SmsGateway $gateway)
    {
        $gateway->delete();
        return back()->with('status', 'Gateway deleted.');
    }

    private function validateData(Request $request, GatewayManager $manager): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', 'string', 'in:'.implode(',', array_keys($manager->available()))],
            'settings_json' => ['nullable', 'string'],
            'sms_types' => ['nullable', 'array'],
            'countries' => ['nullable', 'string', 'max:500'],
            'priority' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'supports_inbound' => ['nullable', 'boolean'],
        ]);

        // settings is provided as a JSON blob in the admin UI; validate it parses.
        $settings = [];
        if (! empty($validated['settings_json'])) {
            $settings = json_decode($validated['settings_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'settings_json' => 'Settings must be valid JSON.',
                ]);
            }
        }

        $countries = array_values(array_filter(array_map('trim',
            preg_split('/[,\s]+/', $validated['countries'] ?? ''))));

        return [
            'name' => $validated['name'],
            'driver' => $validated['driver'],
            'settings' => $settings, // encrypted by the model cast
            'sms_types' => $validated['sms_types'] ?? [],
            'countries' => $countries,
            'priority' => $validated['priority'],
            'is_active' => $request->boolean('is_active'),
            'supports_inbound' => $request->boolean('supports_inbound'),
        ];
    }
}
