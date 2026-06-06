@extends('install.layout')

@section('content')
<div class="card card-body">
    <h5>Step 1 — Requirements</h5>
    <table class="table">
        @foreach($checks as $label => $ok)
            <tr>
                <td>{{ $label }}</td>
                <td class="text-end">{!! $ok ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">Missing</span>' !!}</td>
            </tr>
        @endforeach
    </table>
    @if(collect($checks)->every(fn ($v) => $v))
        <a href="{{ route('install.database.form') }}" class="btn btn-primary">Continue</a>
    @else
        <div class="alert alert-warning mb-0">Resolve the failing requirements, then reload.</div>
    @endif
</div>
@endsection
