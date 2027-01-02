@extends('layouts.admin')
@section('title', 'Batch ' . $batch->batch_code)

@section('content')
<div class="card p-3 mb-3 d-flex flex-md-row justify-content-between align-items-md-center gap-2">
    <div>
        <div class="fw-bold d-flex align-items-center gap-2">
            <span>{{ $batch->package?->name }} — {{ $batch->status === 'FREE' ? 'FREE (₦0)' : $batch->package?->formattedPrice() }}</span>
            @if ($batch->status === 'FREE')
                <span class="badge bg-success">FREE</span>
            @endif
        </div>
        <div class="small text-muted">Batch: <span class="font-monospace">{{ $batch->batch_code }}</span> • {{ $batch->quantity }} single-PIN voucher(s)</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => '58mm']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Print 58mm</a>
        <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => '80mm']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Print 80mm</a>
        <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => 'a4']) }}" target="_blank" class="btn btn-sm btn-primary">Print A4 Sheet</a>
        @if (auth()->user()->hasRole('super_admin'))
            <form method="POST" action="{{ route('admin.vouchers.batch.destroy', $batch) }}" class="d-inline" data-confirm="Delete batch {{ $batch->batch_code }} and all {{ $batch->quantity }} voucher(s)?">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3 me-1"></i>Delete Batch</button>
            </form>
        @endif
    </div>
</div>

@if (session('free_pins'))
<div class="card p-3 mb-3 border-success">
    <div class="fw-bold text-success mb-2"><i class="bi bi-gift-fill me-1"></i> Free Voucher PIN(s) Ready — Tap to Copy</div>
    <div class="d-flex flex-wrap gap-2">
        @foreach (session('free_pins') as $pin)
            <button type="button" class="btn btn-outline-success font-monospace fw-bold" onclick="dwCopy('{{ $pin }}', 'Free PIN')">
                {{ $pin }} <i class="bi bi-copy ms-1"></i>
            </button>
        @endforeach
    </div>
</div>
@endif

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>#</th><th>Voucher PIN</th><th>Note</th><th>Status</th><th>Router Sync</th><th>Sold / Redeemed</th></tr>
            </thead>
            <tbody>
            @foreach ($vouchers as $v)
                <tr>
                    <td class="small text-muted">{{ $v->id }}</td>
                    <td class="font-monospace fw-bold fs-6 text-info">
                        {{ $v->username }}
                        <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-secondary" onclick="dwCopy('{{ $v->username }}', 'Voucher PIN')" title="Copy Voucher PIN"><i class="bi bi-copy"></i></button>
                    </td>
                    <td class="small text-muted">{{ $v->status_reason ?: '—' }}</td>
                    <td><span class="badge {{ $v->status === 'AVAILABLE' ? 'bg-success' : ($v->status === 'VOIDED' ? 'bg-danger' : 'bg-secondary') }}">{{ $v->status }}</span></td>
                    <td class="small">{{ $v->router_provision_status }}</td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($v->redeemed_at ?? $v->sold_at) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $vouchers->links() }}</div>
</div>
@endsection
