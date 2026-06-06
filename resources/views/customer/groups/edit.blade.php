@extends('layouts.portal')
@section('title', 'Edit Group')

@section('content')
<h3 class="mb-4">Edit Group</h3>
<form method="POST" action="{{ route('groups.update', $group) }}" class="card card-body" style="max-width: 640px;">
    @csrf @method('PUT')
    @include('customer.groups._form', ['group' => $group])
    <button class="btn btn-primary">Save</button>
</form>
@endsection
