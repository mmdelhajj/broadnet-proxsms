@extends('layouts.portal')
@section('title', 'History')

@section('content')
<h3 class="mb-4">Message History</h3>

<form method="GET" class="row g-2 mb-3">
    <div class="col-auto">
        <select name="direction" class="form-select">
            <option value="">Any direction</option>
            <option value="outbound" @selected(request('direction')==='outbound')>Outbound</option>
            <option value="inbound" @selected(request('direction')==='inbound')>Inbound</option>
        </select>
    </div>
    <div class="col-auto">
        <select name="type" class="form-select">
            <option value="">Any type</option>
            @foreach(['plain','mms','whatsapp','voice'] as $t)
                <option value="{{ $t }}" @selected(request('type')===$t)>{{ ucfirst($t) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-auto"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead><tr><th>Dir</th><th>To / From</th><th>Type</th><th>Status</th><th>Body</th><th>When</th></tr></thead>
            <tbody>
            @forelse($messages as $m)
                <tr>
                    <td>{{ $m->direction === 'inbound' ? '⬇' : '⬆' }}</td>
                    <td>{{ $m->direction === 'inbound' ? $m->from : $m->to }}</td>
                    <td>{{ $m->type }}</td>
                    <td><span class="badge bg-secondary">{{ $m->status }}</span></td>
                    <td class="small text-truncate" style="max-width:280px">{{ $m->body }}</td>
                    <td class="small">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No messages.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $messages->links() }}</div>
@endsection
