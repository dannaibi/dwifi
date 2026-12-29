@extends('layouts.admin')
@section('title', 'Cash Registers')

@section('content')
<div class="card p-3">
    <h2 class="h6 fw-bold mb-3">Cashier Shift History</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Cashier</th><th>Opened</th><th>Closed</th><th>Opening Float</th><th>Expected</th><th>Counted</th><th>Variance</th><th>Status</th></tr>
            </thead>
            <tbody>
            @forelse ($registers as $reg)
                <tr>
                    <td class="small fw-semibold">{{ $reg->staff?->name }}</td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($reg->opened_at) }}</td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($reg->closed_at) }}</td>
                    <td class="small">{{ \App\Support\Money::formatKobo((int) $reg->opening_balance_kobo) }}</td>
                    <td class="small">{{ $reg->expected_cash_kobo !== null ? \App\Support\Money::formatKobo((int) $reg->expected_cash_kobo) : '—' }}</td>
                    <td class="small">{{ $reg->closing_balance_kobo !== null ? \App\Support\Money::formatKobo((int) $reg->closing_balance_kobo) : '—' }}</td>
                    <td class="small fw-bold {{ ($reg->variance_kobo ?? 0) < 0 ? 'text-danger' : 'text-success' }}">
                        {{ $reg->variance_kobo !== null ? \App\Support\Money::formatKobo((int) $reg->variance_kobo) : '—' }}
                    </td>
                    <td><span class="badge {{ $reg->status === 'OPEN' ? 'bg-success' : 'bg-secondary' }}">{{ $reg->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-3">No shifts opened yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $registers->links() }}</div>
</div>
@endsection
