@extends('layouts.portal')
@section('title', 'Scheduler Health')

@section('content')
<h3 class="mb-4">Scheduler Health</h3>

<div class="row g-3 mb-4">
    <div class="col"><div class="card card-body"><small class="text-muted">Pending jobs</small><div class="h4 mb-0">{{ $pendingJobs }}</div></div></div>
    <div class="col"><div class="card card-body"><small class="text-muted">Failed jobs</small><div class="h4 mb-0 {{ $failedJobs ? 'text-danger' : '' }}">{{ $failedJobs }}</div></div></div>
</div>

<div class="card mb-4">
    <div class="card-header">Scheduled commands</div>
    <table class="table mb-0 align-middle">
        <thead><tr><th>Command</th><th>Last run</th><th>Runs</th><th>Failures</th></tr></thead>
        <tbody>
        @forelse($summary as $s)
            <tr>
                <td><code>{{ $s->command }}</code></td>
                <td class="small">{{ \Illuminate\Support\Carbon::parse($s->last_run)->diffForHumans() }}</td>
                <td>{{ $s->runs }}</td>
                <td class="{{ $s->failures ? 'text-danger' : '' }}">{{ $s->failures }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No scheduler runs recorded yet (cron not running?).</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">Recent runs</div>
    <table class="table table-sm mb-0">
        <thead><tr><th>Command</th><th>Status</th><th>When</th></tr></thead>
        <tbody>
        @foreach($recent as $r)
            <tr>
                <td><code>{{ $r->command }}</code></td>
                <td>{!! $r->status === 'success' ? '<span class="badge bg-success">ok</span>' : '<span class="badge bg-danger">failed</span>' !!}</td>
                <td class="small">{{ $r->ran_at->format('Y-m-d H:i') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
