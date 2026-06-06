<div class="mb-3">
    <label class="form-label">Name</label>
    <input name="name" class="form-control" value="{{ old('name', $group->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Custom fields</label>
    <input name="custom_fields" class="form-control"
           value="{{ old('custom_fields', isset($group) && $group->custom_fields ? implode(', ', $group->custom_fields) : '') }}"
           placeholder="birthday, city, plan">
    <small class="text-muted">Comma-separated. Usable as merge tags, e.g. {birthday}.</small>
</div>
<div class="row">
    <div class="col mb-3">
        <label class="form-label">Opt-in keyword</label>
        <input name="optin_keyword" class="form-control" value="{{ old('optin_keyword', $group->optin_keyword ?? '') }}">
    </div>
    <div class="col mb-3">
        <label class="form-label">Opt-out keyword</label>
        <input name="optout_keyword" class="form-control" value="{{ old('optout_keyword', $group->optout_keyword ?? '') }}">
    </div>
</div>
<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="public_subscribe" value="1" id="ps" @checked(old('public_subscribe', $group->public_subscribe ?? false))>
    <label class="form-check-label" for="ps">Enable public subscribe / unsubscribe pages</label>
</div>
@if(isset($group) && $group->public_subscribe && $group->public_token)
    <div class="alert alert-light small">
        Subscribe page: <a href="{{ route('public.subscribe', $group->public_token) }}" target="_blank">{{ route('public.subscribe', $group->public_token) }}</a><br>
        Unsubscribe page: <a href="{{ route('public.unsubscribe', $group->public_token) }}" target="_blank">{{ route('public.unsubscribe', $group->public_token) }}</a><br>
        <strong>Embed:</strong> <code>&lt;iframe src="{{ route('public.subscribe', $group->public_token) }}" width="420" height="320"&gt;&lt;/iframe&gt;</code>
    </div>
@endif
