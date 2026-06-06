@extends('layouts.portal')
@section('title', 'Edit Gateway')

@section('content')
<h3 class="mb-4">Edit Sending Server</h3>
<form method="POST" action="{{ route('admin.gateways.update', $gateway) }}" class="card card-body" style="max-width:720px;">
    @csrf @method('PUT')
    @include('admin.gateways._form', ['gateway' => $gateway])
    <button class="btn btn-primary">Save</button>
</form>
@endsection
