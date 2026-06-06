@php($p = $plan ?? null)
<div class="row">
    <div class="col-md-8 mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $p->name ?? '') }}" required></div>
    <div class="col-md-4 mb-3"><label class="form-label">Price</label><input type="number" step="0.01" name="price" class="form-control" value="{{ old('price', $p->price ?? 0) }}" required></div>
</div>
<div class="mb-3"><label class="form-label">Description</label><input name="description" class="form-control" value="{{ old('description', $p->description ?? '') }}"></div>
<div class="row">
    <div class="col mb-3"><label class="form-label">Billing cycle</label>
        <select name="billing_cycle" class="form-select">
            @foreach(['monthly','yearly','onetime'] as $c)<option value="{{ $c }}" @selected(old('billing_cycle', $p->billing_cycle ?? 'monthly')===$c)>{{ $c }}</option>@endforeach
        </select>
    </div>
    <div class="col mb-3"><label class="form-label">Included credits</label><input type="number" step="0.01" name="included_credits" class="form-control" value="{{ old('included_credits', $p->included_credits ?? 0) }}" required></div>
    <div class="col mb-3"><label class="form-label">Speed (msg/min)</label><input type="number" name="speed_limit" class="form-control" value="{{ old('speed_limit', $p->speed_limit ?? 60) }}" required></div>
    <div class="col mb-3"><label class="form-label">Sender ID limit</label><input type="number" name="sender_id_limit" class="form-control" value="{{ old('sender_id_limit', $p->sender_id_limit ?? 1) }}" required></div>
</div>
<div class="mb-3">
    <label class="form-label">Allowed SMS types</label><br>
    @foreach(['plain','mms','whatsapp','voice'] as $t)
        <label class="me-3"><input type="checkbox" name="allowed_sms_types[]" value="{{ $t }}"
            @checked(in_array($t, old('allowed_sms_types', $p->allowed_sms_types ?? ['plain']) ?: []))> {{ $t }}</label>
    @endforeach
</div>
@foreach(['is_popular' => 'Popular', 'no_expiry' => 'No expiry', 'is_active' => 'Active', 'dlt_required' => 'DLT required'] as $field => $label)
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="{{ $field }}"
            @checked(old($field, $p->$field ?? ($field === 'is_active')))>
        <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
    </div>
@endforeach
<div class="mt-3"></div>
