@extends('layouts.portal')
@section('title', 'Sender IDs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="page-title">Sender ID Approvals</div>
        <div class="page-sub">Approve a sender, auto-submit it to Broadnet, then confirm Broadnet's decision.</div>
    </div>
    <div class="d-flex gap-2">
        @if($pendingCount)<span class="badge badge-soft-warning rounded-pill fs-6">{{ $pendingCount }} pending</span>@endif
        @if($awaitingCount)<span class="badge badge-soft-info rounded-pill fs-6">{{ $awaitingCount }} awaiting Broadnet</span>@endif
    </div>
</div>

<div class="btn-group mb-3">
    @foreach(['' => 'All', 'pending' => 'Pending', 'provider_pending' => 'Awaiting Broadnet', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('admin.sender-ids.index', array_filter(['status'=>$key])) }}"
           class="btn btn-sm {{ (string)$filter === (string)$key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Sender ID</th><th>Customer</th><th>Stage</th><th>Provider response</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse($senderIds as $s)
                <tr>
                    <td class="fw-medium">{{ $s->sender_id }}</td>
                    <td class="text-secondary small">{{ $s->user->email ?? '— global —' }}</td>
                    <td>
                        @php($tone = in_array($s->status,['approved'])?'success':(in_array($s->status,['rejected','provider_rejected','blocked'])?'danger':(($s->status==='provider_pending')?'info':'warning')))
                        <span class="badge badge-soft-{{ $tone }} rounded-pill">{{ $s->adminLabel() }}</span>
                        @if($s->gateway)<div class="small text-secondary mt-1">via {{ $s->gateway->name }}</div>@endif
                    </td>
                    <td class="small text-secondary" style="max-width:220px">{{ \Illuminate\Support\Str::limit($s->provider_response, 80) }}</td>
                    <td class="text-end">
                        @if($s->status === 'pending')
                            <form method="POST" action="{{ route('admin.sender-ids.approve', $s) }}" class="d-inline">
                                @csrf<button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Approve &amp; submit</button>
                            </form>
                            <form method="POST" action="{{ route('admin.sender-ids.reject', $s) }}" class="d-inline">
                                @csrf<button class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        @elseif($s->status === 'provider_pending')
                            <form method="POST" action="{{ route('admin.sender-ids.verify', $s) }}" class="d-inline">
                                @csrf<button class="btn btn-sm btn-info text-white"><i class="bi bi-broadcast-pin"></i> Verify with Broadnet</button>
                            </form>
                            <form method="POST" action="{{ route('admin.sender-ids.providerApproved', $s) }}" class="d-inline">
                                @csrf<button class="btn btn-sm btn-success">Mark approved</button>
                            </form>
                            <form method="POST" action="{{ route('admin.sender-ids.providerRejected', $s) }}" class="d-inline">
                                @csrf<button class="btn btn-sm btn-outline-danger">Mark rejected</button>
                            </form>
                        @else
                            @if($s->status !== 'blocked')
                                <form method="POST" action="{{ route('admin.sender-ids.block', $s) }}" class="d-inline">
                                    @csrf<button class="btn btn-sm btn-outline-warning">Block</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.sender-ids.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Delete?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">No sender IDs.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $senderIds->links() }}</div>

<div class="alert alert-light mt-3 small">
    <i class="bi bi-info-circle me-1"></i>
    <strong>Flow:</strong> Customer requests → <em>Pending</em> → you <strong>Approve &amp; submit</strong> (emails Broadnet, status becomes <em>Awaiting Broadnet</em>) →
    <strong>Verify with Broadnet</strong> does a test-send (auto-approves if accepted), or mark the decision manually once Broadnet confirms.
    Customers only see “Approved” after the final Broadnet approval.
    Set the registration email &amp; test number in <a href="{{ route('admin.settings.edit') }}">Settings</a>.
</div>
@endsection
