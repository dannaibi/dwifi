@extends('layouts.admin')
@section('title', 'Reports')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3">
            <div class="small text-muted">Total Settled Revenue</div>
            <div class="fs-4 fw-bold text-success">{{ \App\Support\Money::formatKobo($totalRevenueKobo) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <div class="small text-muted">Total Operating Expenses</div>
            <div class="fs-4 fw-bold text-danger">{{ \App\Support\Money::formatKobo($totalExpenseKobo) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <div class="small text-muted">Net Position</div>
            <div class="fs-4 fw-bold text-primary">{{ \App\Support\Money::formatKobo($netPositionKobo) }}</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Sales by Payment Channel</h2>
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Channel</th><th>Tx Count</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                @forelse ($byChannel as $row)
                    <tr>
                        <td>{{ $row->name }}</td>
                        <td>{{ $row->tx_count }}</td>
                        <td class="text-end fw-bold">{{ \App\Support\Money::formatKobo((int) $row->total_kobo) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">No data yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Sales by Package</h2>
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Package</th><th>Units Sold</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                @forelse ($byPackage as $row)
                    <tr>
                        <td>{{ $row->name }}</td>
                        <td>{{ $row->tx_count }}</td>
                        <td class="text-end fw-bold">{{ \App\Support\Money::formatKobo((int) $row->total_kobo) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">No data yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
