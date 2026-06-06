@extends('layouts.portal')
@section('title', 'New Campaign')

@section('content')
<h3 class="mb-4">New Campaign</h3>

<form method="POST" action="{{ route('campaigns.store') }}" class="card card-body" style="max-width: 820px;">
    @csrf
    <div class="row">
        <div class="col-md-8 mb-3">
            <label class="form-label">Campaign name</label>
            <input name="name" class="form-control" value="{{ old('name') }}" required>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
                @foreach(['plain' => 'Plain SMS', 'mms' => 'MMS', 'whatsapp' => 'WhatsApp', 'voice' => 'Voice'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('type') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Recipients — contact groups</label>
        <div class="row">
            @forelse($groups as $g)
                <div class="col-md-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="group_ids[]" value="{{ $g->id }}" id="g{{ $g->id }}">
                        <label class="form-check-label" for="g{{ $g->id }}">{{ $g->name }} ({{ $g->contacts_count }})</label>
                    </div>
                </div>
            @empty
                <div class="col"><small class="text-muted">No groups yet — <a href="{{ route('groups.create') }}">create one</a> or paste numbers below.</small></div>
            @endforelse
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">…or paste numbers</label>
        <textarea name="numbers" rows="2" class="form-control" placeholder="+15551230001, ...">{{ old('numbers') }}</textarea>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">Sender ID</label>
            <select name="sender_id" class="form-select">
                <option value="">— Auto —</option>
                @foreach($senderIds as $s)<option value="{{ $s->sender_id }}">{{ $s->sender_id }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Schedule (optional)</label>
            <input type="datetime-local" name="scheduled_at" class="form-control" value="{{ old('scheduled_at') }}">
        </div>
    </div>

    @include('partials.ai-generate', ['target' => 'sms-body'])

    <div class="mb-3">
        <label class="form-label">Message</label>
        <textarea name="body" id="sms-body" rows="4" class="form-control" maxlength="2000" required>{{ old('body') }}</textarea>
        <div class="d-flex justify-content-between small text-muted mt-1">
            <span>Tags: {first_name} {last_name} · SpinTax: {hi|hey}</span>
            <span id="sms-counter"></span>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">DLT Template ID (India compliance — required on some plans)</label>
        <input name="dlt_template_id" class="form-control" value="{{ old('dlt_template_id') }}">
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="append_unsubscribe" value="1" id="unsub">
        <label class="form-check-label" for="unsub">Append unsubscribe text</label>
    </div>

    <button class="btn btn-primary">Create &amp; queue</button>
</form>

<script>
(function () {
    const gsmBasic = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ ÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    const gsmExt = "^{}\\[~]|€";
    const body = document.getElementById('sms-body'), out = document.getElementById('sms-counter');
    function a(t){const c=Array.from(t);let g=c.every(x=>gsmBasic.includes(x)||gsmExt.includes(x));let u,s,m,e;if(g){u=c.reduce((n,x)=>n+(gsmExt.includes(x)?2:1),0);s=160;m=153;e='GSM7';}else{u=c.length;s=70;m=67;e='UCS2';}let seg=u===0?0:(u<=s?1:Math.ceil(u/m));return u+' chars · '+seg+' segments · '+e;}
    function up(){out.textContent=a(body.value);} body.addEventListener('input',up); up();
})();
</script>
@endsection
