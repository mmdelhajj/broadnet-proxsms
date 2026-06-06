@extends('layouts.portal')
@section('title', 'Announcements')

@section('content')
<h3 class="mb-4">Announcements</h3>

@forelse($announcements as $a)
    <div class="card mb-3">
        <div class="card-body">
            <h5>{{ $a->title }}</h5>
            <p class="mb-1">{{ $a->body }}</p>
            <small class="text-muted">{{ $a->created_at->diffForHumans() }}</small>
        </div>
    </div>
@empty
    <div class="alert alert-light">No announcements.</div>
@endforelse

{{ $announcements->links() }}
@endsection
