@extends('layouts.admin')
@section('title', 'Reseller Portal')

@section('content')
@if (! $reseller)
    <div class="card p-4 text-center text-muted">
        <i class="bi bi-shop fs-2 mb-2"></i>
        <div>No reseller account linked to your user yet.</div>
    </div>
@else
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card kpi-card p-3">
                <div class="small text-muted">Reseller Account</div>
                <div class="fs-5 fw-bold mt-1">{{ $reseller->business_name }}</div>
                <div class="small font-monospace text-muted">{{ $reseller->reseller_code }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kpi-card p-3">
                <div class="small text-muted">Wallet Balance</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ \App\Support\Money::formatKobo((int) ($reseller->wallet?->balance_kobo ?? 0)) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kpi-card p-3">
                <div class="small text-muted">Commission Rate</div>
                <div class="fs-4 fw-bold text-primary mt-1">
                    {{ $reseller->commission_type === 'PERCENT' ? $reseller->commission_value . '%' : \App\Support\Money::formatKobo((int) $reseller->commission_value) }}
                </div>
            </div>
        </div>
    </div>

    <div class="card p-3">
        <h2 class="h6 fw-bold mb-3">Allocated Voucher Batches</h2>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Batch</th><th>Package</th><th>Qty</th><th>Available</th><th>Sold</th><th>Status</th></tr>
                </thead>
                <tbody>
                @forelse ($batches as $batch)
                    <tr>
                        <td class="font-monospace small fw-semibold">{{ $batch->batch_code }}</td>
                        <td class="small">{{ $batch->package?->name }}</td>
                        <td>{{ $batch->quantity }}</td>
                        <td class="text-success fw-semibold">{{ $batch->available_count }}</td>
                        <td>{{ $batch->sold_count }}</td>
                        <td><span class="badge bg-info text-dark">{{ $batch->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No batches allocated yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
