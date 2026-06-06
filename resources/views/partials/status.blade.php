@php
    $map = [
        'delivered' => 'success', 'sent' => 'info', 'received' => 'info',
        'queued' => 'secondary', 'sending' => 'warning',
        'failed' => 'danger', 'rejected' => 'danger', 'undelivered' => 'warning',
        'paused' => 'warning', 'done' => 'success', 'queuing' => 'secondary',
        'active' => 'success', 'suspended' => 'danger', 'pending' => 'warning',
        'paid' => 'success', 'cancelled' => 'secondary', 'approved' => 'success', 'blocked' => 'danger',
    ];
    $tone = $map[strtolower($status)] ?? 'secondary';
@endphp
<span class="badge badge-soft-{{ $tone }} rounded-pill">{{ ucfirst($status) }}</span>
