@extends('layouts.portal')
@section('title', 'Quick Send')

@section('content')
<h3 class="mb-4">Quick Send</h3>

<form method="POST" action="{{ route('quicksend.store') }}" class="card card-body" style="max-width: 760px;">
    @csrf
    <div class="mb-3">
        <label class="form-label">Recipient numbers</label>
        <textarea name="numbers" rows="3" class="form-control" placeholder="+15551230001, +15551230002 ...">{{ old('numbers') }}</textarea>
        <small class="text-muted">Separate with commas, spaces or new lines.</small>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">Sender ID</label>
            <select name="sender_id" class="form-select">
                <option value="">— Auto —</option>
                @foreach($senderIds as $s)
                    <option value="{{ $s->sender_id }}">{{ $s->sender_id }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
                @foreach(['plain' => 'Plain SMS', 'mms' => 'MMS', 'whatsapp' => 'WhatsApp', 'voice' => 'Voice'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('type') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @include('partials.ai-generate', ['target' => 'sms-body'])

    <div class="mb-2">
        <label class="form-label">Message</label>
        <textarea name="body" id="sms-body" rows="4" class="form-control" maxlength="2000">{{ old('body') }}</textarea>
        <div class="d-flex justify-content-between small text-muted mt-1">
            <span>Tags: {first_name} {last_name} · SpinTax: {hi|hey|hello}</span>
            <span id="sms-counter">0 chars · 0 segments · GSM7</span>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Media URL (MMS/WhatsApp)</label>
        <input type="url" name="media_url" class="form-control" value="{{ old('media_url') }}">
    </div>

    <button class="btn btn-primary">Send</button>
</form>

<script>
// Live character + segment counter with GSM-7/UCS-2 auto-detection (mirrors server logic).
(function () {
    const gsmBasic = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ ÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    const gsmExt = "^{}\\[~]|€";
    const body = document.getElementById('sms-body');
    const out = document.getElementById('sms-counter');
    function analyse(text) {
        const chars = Array.from(text);
        let isGsm = chars.every(c => gsmBasic.includes(c) || gsmExt.includes(c));
        let units, single, multi, enc;
        if (isGsm) {
            units = chars.reduce((n, c) => n + (gsmExt.includes(c) ? 2 : 1), 0);
            single = 160; multi = 153; enc = 'GSM7';
        } else {
            units = chars.length; single = 70; multi = 67; enc = 'UCS2';
        }
        let seg = units === 0 ? 0 : (units <= single ? 1 : Math.ceil(units / multi));
        return units + ' chars · ' + seg + ' segments · ' + enc;
    }
    function update() { out.textContent = analyse(body.value); }
    body.addEventListener('input', update); update();
})();
</script>
@endsection
