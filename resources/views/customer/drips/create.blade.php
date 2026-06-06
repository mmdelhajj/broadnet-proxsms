@extends('layouts.portal')
@section('title', 'New Drip Campaign')

@section('content')
<h3 class="mb-4">New Drip Campaign</h3>

<form method="POST" action="{{ route('drips.store') }}" class="card card-body" style="max-width:760px;">
    @csrf
    <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">Group (auto-enrolled)</label>
            <select name="group_id" class="form-select" required>
                <option value="">Select…</option>
                @foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }} ({{ $g->contacts_count }})</option>@endforeach
            </select>
        </div>
    </div>
    <div class="mb-3"><label class="form-label">Sender ID</label><input name="sender_id" class="form-control"></div>

    <h6>Steps</h6>
    <div id="steps">
        <div class="row g-2 mb-2 step">
            <div class="col-3"><input type="number" name="steps[0][delay_minutes]" class="form-control" value="0" min="0" placeholder="Delay (min)"></div>
            <div class="col-9">
                <div class="input-group">
                    <input name="steps[0][body]" id="dstep-0" class="form-control" placeholder="Message body" required>
                    <button type="button" class="btn btn-outline-secondary ai-step-btn" data-target="dstep-0" title="Write this step with AI"><i class="bi bi-stars text-primary"></i></button>
                </div>
            </div>
        </div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" onclick="addStep()">+ Add step</button>
    <small class="text-muted d-block mb-3">Delay is measured from the previous step (first step delay is from enrollment). Use <i class="bi bi-stars text-primary"></i> to write a step with AI.</small>

    <button class="btn btn-primary">Create &amp; enroll</button>
</form>

<script>
let n = 1;
function addStep() {
    const div = document.createElement('div');
    div.className = 'row g-2 mb-2 step';
    div.innerHTML = `<div class="col-3"><input type="number" name="steps[${n}][delay_minutes]" class="form-control" value="1440" min="0" placeholder="Delay (min)"></div>`
        + `<div class="col-9"><div class="input-group">`
        + `<input name="steps[${n}][body]" id="dstep-${n}" class="form-control" placeholder="Message body" required>`
        + `<button type="button" class="btn btn-outline-secondary ai-step-btn" data-target="dstep-${n}" title="Write this step with AI"><i class="bi bi-stars text-primary"></i></button>`
        + `</div></div>`;
    document.getElementById('steps').appendChild(div);
    n++;
}

// Per-step AI writer (asks for a short description, then fills that step).
@if(Route::has('ai.generate'))
document.addEventListener('click', async function (e) {
    const btn = e.target.closest('.ai-step-btn');
    if (!btn) return;
    const target = document.getElementById(btn.getAttribute('data-target'));
    const prompt = window.prompt("Describe this step's SMS:", target.value || '');
    if (!prompt) return;
    const orig = btn.innerHTML; btn.disabled = true; btn.innerHTML = '…';
    try {
        const res = await fetch("{{ route('ai.generate') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ prompt })
        });
        const data = await res.json();
        if (data.ok) target.value = data.text; else alert(data.error || 'AI failed');
    } catch (err) { alert('AI request failed'); }
    btn.disabled = false; btn.innerHTML = orig;
});
@endif
</script>
@endsection
