@extends('layouts.admin')
@section('title', $customer->full_name)

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card p-4 h-100">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="brand-badge" style="width:56px;height:56px;border-radius:50%;font-size:1.4rem;">{{ strtoupper(mb_substr($customer->full_name, 0, 1)) }}</div>
                <div>
                    <div class="fw-bold fs-5">{{ $customer->full_name }}</div>
                    <div class="small font-monospace text-muted">{{ $customer->customer_no }}</div>
                </div>
            </div>
            <div class="small mb-1"><i class="bi bi-telephone me-2 text-muted"></i>{{ $customer->phone ?: '—' }}</div>
            <div class="small mb-3"><i class="bi bi-envelope me-2 text-muted"></i>{{ $customer->email ?: '—' }}</div>
            <div class="d-flex justify-content-between border-top pt-3">
                <div><div class="small text-muted">Total spent</div><div class="fw-bold text-info">{{ \App\Support\Money::formatKobo($totalSpentKobo) }}</div></div>
                <div class="text-end"><div class="small text-muted">Status</div><span class="badge rounded-pill {{ $customer->status === 'ACTIVE' ? 'bg-success' : 'bg-secondary' }}">{{ $customer->status }}</span></div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card p-4 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-journal-text text-warning me-1"></i> Support notes &amp; account status</h2>
            <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
                @csrf
                <textarea name="notes" rows="4" class="form-control mb-3" maxlength="1000" placeholder="Support notes, complaints, preferences…">{{ old('notes', $customer->notes) }}</textarea>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <select name="status" class="form-select form-select-sm" style="max-width:180px;">
                        <option value="ACTIVE" @selected($customer->status === 'ACTIVE')>Active</option>
                        <option value="SUSPENDED" @selected($customer->status === 'SUSPENDED')>Suspended</option>
                    </select>
                    @if (auth()->user()->hasRole(['super_admin', 'support_agent']))
                        <button class="btn btn-primary btn-sm">Save</button>
                    @else
                        <span class="small text-muted">Read-only for your role.</span>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-credit-card text-info me-1"></i> Purchase history</h2>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Order</th><th>Package</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            @forelse ($customer->payments->sortByDesc('id') as $p)
                <tr>
                    <td class="font-monospace small">{{ $p->order_no }}</td>
                    <td class="small">{{ $p->package?->name }}</td>
                    <td class="fw-semibold">{{ $p->formattedAmount() }}</td>
                    <td><span class="badge rounded-pill {{ $p->status === 'SUCCESS' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $p->status }}</span></td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($p->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No purchases linked to this customer.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>

    <div class="col-lg-6"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-ticket-perforated text-success me-1"></i> Subscriptions</h2>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Voucher</th><th>Package</th><th>Status</th><th>Expires</th></tr></thead>
            <tbody>
            @forelse ($customer->subscriptions->sortByDesc('id') as $s)
                <tr>
                    <td class="font-monospace small">{{ $s->voucher?->username ?? '—' }}</td>
                    <td class="small">{{ $s->package?->name }}</td>
                    <td><span class="badge rounded-pill {{ $s->status === 'ACTIVE' ? 'bg-success' : 'bg-secondary' }}">{{ $s->status }}</span></td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($s->expires_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No subscriptions.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>

    <div class="col-12"><div class="card p-3">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-activity text-warning me-1"></i> Recent sessions</h2>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Username</th><th>IP / MAC</th><th>Started</th><th>Ended</th><th>Data</th><th>State</th></tr></thead>
            <tbody>
            @forelse ($sessions as $s)
                <tr>
                    <td class="font-monospace small">{{ $s->username }}</td>
                    <td class="small font-monospace">{{ $s->ip_address }} / {{ $s->mac_address }}</td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($s->started_at) }}</td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($s->ended_at) }}</td>
                    <td class="small">{{ \App\Support\Money::formatBytes($s->bytes_in + $s->bytes_out) }}</td>
                    <td><span class="badge rounded-pill {{ $s->session_state === 'ACTIVE' ? 'bg-success' : 'bg-secondary' }}">{{ $s->session_state }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No sessions recorded.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
</div>
<div class="mt-3"><a href="{{ route('admin.customers') }}" class="small text-decoration-none">&larr; Back to customers</a></div>
@endsection
