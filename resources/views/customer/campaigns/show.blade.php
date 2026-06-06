@extends('layouts.portal')
@section('title', $campaign->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ $campaign->name }}</h3>
    <div class="btn-group">
        @if(in_array($campaign->status, ['queued','sending']))
            <form method="POST" action="{{ route('campaigns.pause', $campaign) }}">@csrf<button class="btn btn-warning btn-sm">Pause</button></form>
        @endif
        @if($campaign->isPaused())
            <form method="POST" action="{{ route('campaigns.resume', $campaign) }}">@csrf<button class="btn btn-success btn-sm">Resume</button></form>
        @endif
        <form method="POST" action="{{ route('campaigns.resend', $campaign) }}" class="ms-2">@csrf<button class="btn btn-outline-secondary btn-sm">Resend failed</button></form>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach(['Status' => $campaign->status, 'Total' => $campaign->total, 'Delivered' => $campaign->delivered, 'Failed' => $campaign->failed, 'Cost' => number_format((float)$campaign->cost, 4)] as $k => $v)
        <div class="col"><div class="card card-body"><small class="text-muted">{{ $k }}</small><div class="h5 mb-0">{{ $v }}</div></div></div>
    @endforeach
</div>

<div class="card">
    <div class="card-header">Messages</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>To</th><th>Status</th><th>Segments</th><th>Cost</th><th>Error</th><th>Sent</th></tr></thead>
            <tbody>
            @foreach($messages as $m)
                <tr>
                    <td>{{ $m->to }}</td>
                    <td><span class="badge bg-secondary">{{ $m->status }}</span></td>
                    <td>{{ $m->segments }}</td>
                    <td>{{ number_format((float)$m->cost, 4) }}</td>
                    <td class="text-danger small">{{ $m->error }}</td>
                    <td class="small">{{ optional($m->sent_at)->diffForHumans() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $messages->links() }}</div>
@endsection
