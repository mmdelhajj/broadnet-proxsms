@extends('layouts.portal')
@section('title', 'Edit Email Template')

@section('content')
<h3 class="mb-4">Edit “{{ $template->name }}”</h3>

<form method="POST" action="{{ route('admin.email-templates.update', $template) }}" class="card card-body" style="max-width:720px;">
    @csrf @method('PUT')
    <div class="mb-3"><label class="form-label">Subject</label><input name="subject" class="form-control" value="{{ old('subject', $template->subject) }}" required></div>
    <div class="mb-3"><label class="form-label">Body</label><textarea name="body" rows="6" class="form-control">{{ old('body', $template->body) }}</textarea>
        <small class="text-muted">Placeholders: <code>{name}</code> <code>{app_name}</code> <code>{url}</code> <code>{balance}</code> <code>{campaign}</code> <code>{delivered}</code> <code>{failed}</code> (depends on template).</small>
    </div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="enabled" value="1" id="en" @checked($template->enabled)><label class="form-check-label" for="en">Enabled</label></div>
    <button class="btn btn-primary">Save</button>
</form>
@endsection
