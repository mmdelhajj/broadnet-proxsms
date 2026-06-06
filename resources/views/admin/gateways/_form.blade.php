@php($g = $gateway ?? null)
<div class="mb-3">
    <label class="form-label">Name</label>
    <input name="name" class="form-control" value="{{ old('name', $g->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Driver</label>
    <select name="driver" class="form-select">
        @foreach($drivers as $key => $label)
            <option value="{{ $key }}" @selected(old('driver', $g->driver ?? '') === $key)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Settings (JSON)</label>
    <textarea name="settings_json" rows="6" class="form-control font-monospace"
              placeholder='{"sid":"...","token":"...","from":"+1...","cost":0.05}'>{{ old('settings_json', $g ? json_encode($g->settings, JSON_PRETTY_PRINT) : '') }}</textarea>
    <small class="text-muted">
        Stored encrypted. For <b>generic_http</b> / custom servers use:
        url, method, body_format, headers, params (with {to}{from}{message}), success_http, message_id_path, cost.
    </small>
</div>
<div class="mb-3">
    <label class="form-label">SMS types (blank = any)</label>
    <div>
        @foreach(['plain','mms','whatsapp','voice'] as $t)
            <label class="me-3"><input type="checkbox" name="sms_types[]" value="{{ $t }}"
                @checked(in_array($t, old('sms_types', $g->sms_types ?? []) ?: []))> {{ $t }}</label>
        @endforeach
    </div>
</div>
<div class="row">
    <div class="col mb-3">
        <label class="form-label">Countries (ISO, comma-sep; blank = any)</label>
        <input name="countries" class="form-control" value="{{ old('countries', $g ? implode(', ', $g->countries ?: []) : '') }}" placeholder="US, IN">
    </div>
    <div class="col mb-3">
        <label class="form-label">Priority (lower = preferred)</label>
        <input type="number" name="priority" class="form-control" value="{{ old('priority', $g->priority ?? 100) }}" required>
    </div>
</div>
<div class="form-check">
    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="ga" @checked(old('is_active', $g->is_active ?? true))>
    <label class="form-check-label" for="ga">Active</label>
</div>
<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="supports_inbound" value="1" id="gi" @checked(old('supports_inbound', $g->supports_inbound ?? false))>
    <label class="form-check-label" for="gi">Supports inbound (two-way / DLR)</label>
</div>
