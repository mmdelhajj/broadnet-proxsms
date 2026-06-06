@extends('layouts.portal')
@section('title', 'Edit Template')

@section('content')
<h3 class="mb-4">Edit Template</h3>
<form method="POST" action="{{ route('templates.update', $template) }}" class="card card-body" style="max-width:640px;">
    @csrf @method('PUT')
    <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $template->name) }}" required></div>
    <div class="mb-3">
        <label class="form-label">Body</label>
        @include('partials.ai-generate', ['target' => 'tpl-body'])
        <textarea name="body" id="tpl-body" rows="4" class="form-control" maxlength="2000" required>{{ old('body', $template->body) }}</textarea>
    </div>
    <button class="btn btn-primary">Save</button>
</form>
@endsection
