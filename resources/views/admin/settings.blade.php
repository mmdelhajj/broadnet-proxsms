@extends('layouts.portal')
@section('title', 'Settings')

@section('content')
<h3 class="mb-4">General Settings</h3>

<form method="POST" action="{{ route('admin.settings.update') }}" class="card card-body" style="max-width:680px;">
    @csrf @method('PUT')
    <div class="mb-3"><label class="form-label">App name</label><input name="app_name" class="form-control" value="{{ old('app_name', $settings['app_name'] ?? 'SendDesk') }}" required></div>
    <div class="row">
        <div class="col mb-3"><label class="form-label">Default currency</label><input name="default_currency" class="form-control" value="{{ old('default_currency', $settings['default_currency'] ?? 'USD') }}" required></div>
        <div class="col mb-3"><label class="form-label">Default timezone</label><input name="default_timezone" class="form-control" value="{{ old('default_timezone', $settings['default_timezone'] ?? 'UTC') }}" required></div>
        <div class="col mb-3"><label class="form-label">Tax %</label><input type="number" step="0.01" name="tax_percent" class="form-control" value="{{ old('tax_percent', $settings['tax_percent'] ?? 0) }}" required></div>
    </div>
    <div class="mb-3"><label class="form-label">Unsubscribe text</label><input name="unsubscribe_text" class="form-control" value="{{ old('unsubscribe_text', $settings['unsubscribe_text'] ?? '') }}"></div>
    <div class="mb-3"><label class="form-label">Spam words (comma-separated)</label><textarea name="spam_words" rows="2" class="form-control">{{ old('spam_words', $settings['spam_words'] ?? '') }}</textarea></div>

    <hr>
    <h6 class="text-secondary">Sender ID approval</h6>
    <div class="form-check form-switch mb-2">
        <input class="form-check-input" type="checkbox" name="sender_require_provider_approval" value="1" id="sra" @checked(($settings['sender_require_provider_approval'] ?? '0') === '1')>
        <label class="form-check-label" for="sra">Require provider (Broadnet) registration for sender IDs</label>
    </div>
    <div class="text-secondary small mb-3">
        Leave <strong>OFF</strong> if your provider accepts any alphanumeric sender (admin approval makes it usable immediately).
        Turn <strong>ON</strong> only if your provider requires each sender to be registered (enables the “Awaiting Broadnet” verify flow).
    </div>
    <div class="row">
        <div class="col mb-3"><label class="form-label">Provider registration email</label><input type="email" name="senderid_provider_email" class="form-control" value="{{ old('senderid_provider_email', $settings['senderid_provider_email'] ?? '') }}" placeholder="support@broadnet.me"></div>
        <div class="col mb-3"><label class="form-label">Verification test number</label><input name="senderid_test_number" class="form-control" value="{{ old('senderid_test_number', $settings['senderid_test_number'] ?? '') }}" placeholder="9617xxxxxxx"></div>
    </div>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="maintenance_mode" value="1" id="mm" @checked(($settings['maintenance_mode'] ?? '0') === '1')>
        <label class="form-check-label" for="mm">Maintenance mode (admins + secret-key holders still get in)</label>
    </div>
    <div class="mb-3"><label class="form-label">Maintenance secret key</label><input name="maintenance_secret" class="form-control" value="{{ old('maintenance_secret', $settings['maintenance_secret'] ?? '') }}" placeholder="?secret=… bypass"></div>

    <hr>
    <h6 class="text-secondary">AI message generation</h6>
    <div class="mb-2"><label class="form-label">AI API key</label><input name="ai_api_key" class="form-control" value="{{ old('ai_api_key', $settings['ai_api_key'] ?? '') }}" placeholder="sk-... (DeepSeek or OpenAI)" autocomplete="off"></div>
    <div class="row">
        <div class="col mb-3"><label class="form-label">API base URL</label><input name="ai_base_url" class="form-control" value="{{ old('ai_base_url', $settings['ai_base_url'] ?? '') }}" placeholder="https://api.deepseek.com/v1"></div>
        <div class="col mb-3"><label class="form-label">Model</label><input name="ai_model" class="form-control" value="{{ old('ai_model', $settings['ai_model'] ?? '') }}" placeholder="deepseek-chat"></div>
    </div>
    <div class="text-secondary small mb-3"><i class="bi bi-info-circle me-1"></i>DeepSeek: base <code>https://api.deepseek.com/v1</code>, model <code>deepseek-chat</code>. OpenAI: base <code>https://api.openai.com/v1</code>, model <code>gpt-4o-mini</code>.</div>

    <button class="btn btn-primary">Save settings</button>
</form>
@endsection
