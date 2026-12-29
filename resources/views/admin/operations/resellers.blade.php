@extends('layouts.admin')
@section('title', 'Resellers')

@section('content')
<div class="card p-3">
    <h2 class="h6 fw-bold mb-3">Reseller Accounts</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Code</th><th>Business Name</th><th>Commission</th><th>Wallet Balance</th><th>Batches</th><th>Status</th></tr>
            </thead>
            <tbody>
            @forelse ($resellers as $r)
                <tr>
                    <td class="font-monospace small">{{ $r->reseller_code }}</td>
                    <td class="fw-semibold">{{ $r->business_name }}</td>
                    <td class="small">{{ $r->commission_type === 'PERCENT' ? $r->commission_value . '%' : \App\Support\Money::formatKobo((int) $r->commission_value) }}</td>
                    <td class="fw-bold">{{ \App\Support\Money::formatKobo((int) ($r->wallet?->balance_kobo ?? 0)) }}</td>
                    <td class="small">{{ $r->voucher_batches_count }}</td>
                    <td><span class="badge bg-success">{{ $r->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No resellers registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
