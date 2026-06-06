@extends('layouts.portal')
@section('title', 'Announcements')

@section('content')
<h3 class="mb-4">Announcements</h3>

<form method="POST" action="{{ route('admin.announcements.store') }}" class="card card-body mb-4" style="max-width:640px;">
    @csrf
    <input name="title" class="form-control mb-2" placeholder="Title" required>
    <textarea name="body" rows="3" class="form-control mb-2" placeholder="Message" required></textarea>
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="send_sms" value="1" id="ss"><label class="form-check-label" for="ss">Also send via SMS to customers with a phone on file</label></div>
    <button class="btn btn-primary">Publish</button>
</form>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Title</th><th>SMS</th><th>Date</th><th></th></tr></thead>
        <tbody>
        @forelse($announcements as $a)
            <tr>
                <td>{{ $a->title }}</td>
                <td>{{ $a->send_sms ? 'Yes' : 'No' }}</td>
                <td class="small">{{ $a->created_at->format('Y-m-d') }}</td>
                <td class="text-end">
                    <form method="POST" action="{{ route('admin.announcements.destroy', $a) }}" onsubmit="return confirm('Delete?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">None yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
