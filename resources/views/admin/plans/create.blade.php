@extends('layouts.portal')
@section('title', 'New Plan')

@section('content')
<h3 class="mb-4">New Plan</h3>
<form method="POST" action="{{ route('admin.plans.store') }}" class="card card-body" style="max-width:760px;">
    @csrf
    @include('admin.plans._form', ['plan' => null])
    <button class="btn btn-primary">Create</button>
</form>
@endsection
