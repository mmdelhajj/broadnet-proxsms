@extends('layouts.portal')
@section('title', 'Edit Plan')

@section('content')
<h3 class="mb-4">Edit Plan</h3>
<form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="card card-body" style="max-width:760px;">
    @csrf @method('PUT')
    @include('admin.plans._form', ['plan' => $plan])
    <button class="btn btn-primary">Save</button>
</form>
@endsection
