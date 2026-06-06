@extends('layouts.portal')
@section('title', 'Sender IDs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="page-title">Sender IDs</div>
        <div class="page-sub">The name/number recipients see as the sender. Each one needs admin approval.</div>
    </div>
    <span class="badge {{ $used >= $limit ? 'badge-soft-danger' : 'badge-soft-info' }} rounded-pill fs-6">
        {{ $used }} / {{ $limit }} used
    </span>
</div>

@if($used < $limit)
    <form method="POST" action="{{ route('sender-ids.store') }}" class="card card-body mb-3" style="max-width:480px;">
        @csrf
        <label class="form-label">Request a new Sender ID</label>
        <div class="input-group">
            <input name="sender_id" class="form-control" placeholder="e.g. MYBRAND" maxlength="11" required>
            <button class="btn btn-primary">Request</button>
        </div>
        <small class="text-secondary mt-1">Letters/numbers, up to 11 chars for alphanumeric senders.</small>
    </form>
@else
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>You've reached your plan's Sender ID limit ({{ $limit }}). Remove one or upgrade your plan to add more.</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Sender ID</th><th>Status</th><th>Default</th><th></th></tr></thead>
            <tbody>
            @forelse($senderIds as $s)
                <tr>
                    <td class="fw-medium">{{ $s->sender_id }}</td>
                    <td>
                        @include('partials.status', ['status' => $s->customerStatus()])
                        @if($s->customerStatus() === 'pending')<div class="small text-secondary mt-1">Under review</div>@endif
                    </td>
                    <td>{!! $s->is_default ? '<i class="bi bi-star-fill text-warning"></i>' : '' !!}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('sender-ids.destroy', $s) }}" onsubmit="return confirm('Remove sender ID?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Remove</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-4"><i class="bi bi-person-badge fs-3 d-block mb-2 opacity-50"></i>No sender IDs yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $senderIds->links() }}</div>
@endsection
