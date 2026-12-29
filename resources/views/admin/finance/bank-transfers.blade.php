@extends('layouts.admin')
@section('title', 'Bank Transfer Verification Desk')

@section('content')
<div class="alert alert-info small border-0">
    <i class="bi bi-info-circle me-1"></i><strong>Control rule:</strong> A transfer claim or screenshot is never proof of payment. Verify the actual credit on the business bank statement before approving.
</div>

<div class="card p-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-muted"><span class="pulse-dot me-1"></span>Live — auto-refreshes every 20s</span>
        <span class="small text-muted" id="dw-live-indicator"></span>
    </div>
    <div id="transfers-live" data-live="20">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Reference</th><th>Order</th><th>Bank / Sender</th><th>Amount</th><th>Proof</th><th>Status</th><th>Claimed</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                @forelse ($transfers as $t)
                    <tr data-key="t{{ $t->id }}-{{ $t->status }}">
                        <td class="font-monospace small fw-semibold">{{ $t->transfer_reference }}</td>
                        <td class="font-monospace small">{{ $t->payment?->order_no }}</td>
                        <td class="small">{{ $t->bank_name }} — {{ $t->sender_name }}</td>
                        <td class="fw-bold">{{ $t->payment?->formattedAmount() }}</td>
                        <td class="small">
                            @if ($t->evidence_path)
                                <a href="{{ asset('storage/' . $t->evidence_path) }}" target="_blank" class="text-info"><i class="bi bi-paperclip"></i> View</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td><span class="badge rounded-pill {{ $t->status === 'VERIFIED' ? 'bg-success' : ($t->status === 'REJECTED' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $t->status }}</span></td>
                        <td class="small text-muted">{{ \App\Support\LocalTime::format($t->claimed_at) }}</td>
                        <td class="text-end text-nowrap">
                            @if (in_array($t->status, ['CLAIMED', 'UNDER_REVIEW']) && auth()->user()->hasRole(['super_admin', 'accountant']))
                                <form method="POST" action="{{ route('admin.finance.bank-transfers.verify', $t) }}" class="d-inline" data-confirm="Confirm the actual bank credit was received for {{ $t->transfer_reference }}?">
                                    @csrf
                                    <button class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> Verify Credit</button>
                                </form>
                                <form method="POST" action="{{ route('admin.finance.bank-transfers.reject', $t) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="rejection_reason" value="Bank credit not confirmed">
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No bank transfer claims yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $transfers->links() }}</div>
    </div>
</div>
@endsection
