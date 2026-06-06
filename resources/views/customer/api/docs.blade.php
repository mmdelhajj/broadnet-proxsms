@extends('layouts.portal')
@section('title', 'API Docs')

@section('content')
<h3 class="mb-4">API Documentation (v1)</h3>

<p>Base URL: <code>{{ url('/api/v1') }}</code> · Auth header:
<code>Authorization: Bearer &lt;your-token&gt;</code></p>

@php($ep = [
    ['GET', '/ping', 'Health check (no auth).'],
    ['GET', '/me', 'Account info + balance.'],
    ['GET', '/balance', 'Current balance + currency.'],
    ['POST', '/sms/send', 'Send SMS. Body: to (string or array), message, from?, type?, media_url?'],
    ['GET', '/messages', 'List messages. Query: status, direction, per_page.'],
    ['GET', '/messages/{id}', 'Get one message.'],
    ['GET', '/contacts', 'List contacts. Query: group_id, per_page.'],
    ['POST', '/contacts', 'Create contact. Body: group_id, phone, first_name?, last_name?, email?'],
])

<div class="card mb-4">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Method</th><th>Endpoint</th><th>Description</th></tr></thead>
        <tbody>
        @foreach($ep as [$m, $path, $desc])
            <tr>
                <td><span class="badge bg-{{ $m === 'GET' ? 'success' : 'primary' }}">{{ $m }}</span></td>
                <td><code>/api/v1{{ $path }}</code></td>
                <td class="small">{{ $desc }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<h5>Example: send an SMS</h5>
<pre class="bg-dark text-light p-3 rounded"><code>curl -X POST {{ url('/api/v1/sms/send') }} \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"to":"+15551230001","message":"Hello {first_name}!","type":"plain"}'</code></pre>

<p class="text-muted small">Responses are JSON. Send returns HTTP 202 with
<code>campaign_id</code>, <code>queued</code>, <code>blocked</code>,
<code>duplicates</code>. Rate limit: 60 requests/minute per token.</p>
@endsection
