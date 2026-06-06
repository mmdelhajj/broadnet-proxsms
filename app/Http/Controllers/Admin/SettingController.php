<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['settings' => Setting::allSettings()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:120'],
            'default_currency' => ['required', 'string', 'max:3'],
            'default_timezone' => ['required', 'string', 'max:64'],
            'unsubscribe_text' => ['nullable', 'string', 'max:190'],
            'spam_words' => ['nullable', 'string', 'max:2000'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'maintenance_mode' => ['nullable', 'boolean'],
            'maintenance_secret' => ['nullable', 'string', 'max:64'],
            'senderid_provider_email' => ['nullable', 'email', 'max:190'],
            'senderid_test_number' => ['nullable', 'string', 'max:32'],
            'sender_require_provider_approval' => ['nullable', 'boolean'],
            'ai_api_key' => ['nullable', 'string', 'max:200'],
            'ai_base_url' => ['nullable', 'string', 'max:200'],
            'ai_model' => ['nullable', 'string', 'max:80'],
        ]);

        // Checkboxes are absent when unchecked — set them explicitly so they can be turned off.
        $booleans = ['maintenance_mode', 'sender_require_provider_approval'];
        foreach ($booleans as $b) {
            $data[$b] = $request->boolean($b) ? '1' : '0';
        }

        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }

        return back()->with('status', 'Settings saved.');
    }
}
