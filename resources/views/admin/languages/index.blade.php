@extends('layouts.portal')
@section('title', 'Languages')

@section('content')
<h3 class="mb-4">Languages &amp; Translations</h3>

<div class="row">
    <div class="col-md-5 mb-4">
        <form method="POST" action="{{ route('admin.languages.store') }}" class="card card-body">
            @csrf
            <h6>Add language</h6>
            <div class="mb-2"><input name="name" class="form-control" placeholder="Français" required></div>
            <div class="row g-2">
                <div class="col"><input name="code" class="form-control" placeholder="fr" maxlength="8" required></div>
                <div class="col"><input name="flag" class="form-control" placeholder="🇫🇷"></div>
            </div>
            <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="rtl" value="1" id="rtl"><label class="form-check-label" for="rtl">Right-to-left</label></div>
            <button class="btn btn-primary mt-2">Add</button>
        </form>
    </div>
    <div class="col-md-7 mb-4">
        <div class="card">
            <table class="table mb-0 align-middle">
                <thead><tr><th>Language</th><th>Code</th><th>Default</th><th></th></tr></thead>
                <tbody>
                @foreach($languages as $l)
                    <tr>
                        <td>{{ $l->flag }} {{ $l->name }}</td>
                        <td>{{ $l->code }}</td>
                        <td>{{ $l->is_default ? '★' : '' }}</td>
                        <td class="text-end">
                            @unless($l->is_default)
                            <form method="POST" action="{{ route('admin.languages.destroy', $l) }}" onsubmit="return confirm('Remove language?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @php($target = $languages->firstWhere('is_default', false) ?? $languages->first())
        @if($target)
        <form method="POST" action="{{ route('admin.languages.translations', $target) }}" class="card card-body mt-3">
            @csrf
            <h6>Import translations (JSON) for <code>{{ $target->code }}</code></h6>
            <textarea name="json" rows="4" class="form-control font-monospace" placeholder='{"welcome":"Bienvenue","dashboard":"Tableau de bord"}'></textarea>
            <small class="text-muted">Used in views as <code>__('db.welcome')</code>.</small>
            <button class="btn btn-primary mt-2">Import</button>
        </form>
        @endif
    </div>
</div>
@endsection
