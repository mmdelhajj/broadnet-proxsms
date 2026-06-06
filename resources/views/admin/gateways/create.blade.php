@extends('layouts.portal')
@section('title', 'Add Gateway')

@section('content')
<h3 class="mb-4">Add Sending Server</h3>

<div class="card card-body mb-3" style="max-width:720px;">
    <label class="form-label">Load a provider preset ({{ count($presets) }} available — covers 250+ via the custom engine)</label>
    <select id="preset" class="form-select">
        <option value="">— Choose a preset to pre-fill —</option>
        @foreach($presets as $i => $p)
            <option value="{{ $i }}">{{ $p['name'] }} ({{ $p['driver'] }})</option>
        @endforeach
    </select>
</div>

<form method="POST" action="{{ route('admin.gateways.store') }}" class="card card-body" style="max-width:720px;">
    @csrf
    @include('admin.gateways._form', ['gateway' => null])
    <button class="btn btn-primary">Create</button>
</form>

<script>
const PRESETS = @json($presets);
document.getElementById('preset').addEventListener('change', function () {
    const p = PRESETS[this.value];
    if (!p) return;
    const driver = document.querySelector('[name=driver]');
    if (driver) driver.value = p.driver;
    const name = document.querySelector('[name=name]');
    if (name && !name.value) name.value = p.name;
    const settings = document.querySelector('[name=settings_json]');
    if (settings) settings.value = JSON.stringify(p.settings, null, 2);
});
</script>
@endsection
