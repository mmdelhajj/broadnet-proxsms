@extends('layouts.portal')
@section('title', 'New Group')

@section('content')
<h3 class="mb-4">New Contact Group</h3>
<form method="POST" action="{{ route('groups.store') }}" class="card card-body" style="max-width: 640px;">
    @csrf
    @include('customer.groups._form', ['group' => null])
    <button class="btn btn-primary">Create</button>
</form>
@endsection
