@extends('layouts.admin')
@section('title', 'Payments')

@section('content')
<div class="card p-3">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach (['PENDING', 'PROCESSING', 'SUCCESS', 'FAILED', 'REFUNDED'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Filter</button></div>
        <div class="col-auto ms-auto">
            <a href="{{ route('admin.finance.payments.export') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Order No</th><th>Package</th><th>Channel</th><th>Amount</th><th>Voucher</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td class="font-monospace small">{{ $p->order_no }}</td>
                    <td class="small">{{ $p->package?->name ?? '—' }}</td>
                    <td class="small">{{ $p->method?->name }}</td>
                    <td class="fw-bold">{{ $p->formattedAmount() }}</td>
                    <td class="font-monospace small">{{ $p->fulfilledVoucher?->username ?? '—' }}</td>
                    <td><span class="badge {{ $p->status === 'SUCCESS' ? 'bg-success' : ($p->status === 'FAILED' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $p->status }}</span></td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($p->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-3">No payments found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $payments->links() }}</div>
</div>
@endsection
