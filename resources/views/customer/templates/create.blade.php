@extends('layouts.portal')
@section('title', 'New Template')

@section('content')
<h3 class="mb-4">New Template</h3>
<form method="POST" action="{{ route('templates.store') }}" class="card card-body" style="max-width:640px;">
    @csrf
    <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
    <div class="mb-3">
        <label class="form-label">Body</label>
        @include('partials.ai-generate', ['target' => 'tpl-body'])
        <textarea name="body" id="tpl-body" rows="4" class="form-control" maxlength="2000" required>{{ old('body') }}</textarea>
    </div>
    <button class="btn btn-primary">Save</button>
</form>
@endsection
