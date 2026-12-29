@extends('layouts.admin')
@section('title', 'Batch ' . $batch->batch_code)

@section('content')
<div class="card p-3 mb-3 d-flex flex-md-row justify-content-between align-items-md-center gap-2">
    <div>
        <div class="fw-bold">{{ $batch->package?->name }} — {{ $batch->package?->formattedPrice() }}</div>
        <div class="small text-muted">Batch: <span class="font-monospace">{{ $batch->batch_code }}</span> • {{ $batch->quantity }} vouchers</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => '58mm']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Print 58mm</a>
        <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => '80mm']) }}" target="_blank" class="btn btn-sm btn-outline-dark">Print 80mm</a>
        <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => 'a4']) }}" target="_blank" class="btn btn-sm btn-primary">Print A4 Sheet</a>
    </div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>#</th><th>Username / Code</th><th>PIN</th><th>Status</th><th>Router Sync</th><th>Sold At</th></tr>
            </thead>
            <tbody>
            @foreach ($vouchers as $v)
                <tr>
                    <td class="small text-muted">{{ $v->id }}</td>
                    <td class="font-monospace fw-semibold">
                        {{ $v->username }}
                        <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-secondary" onclick="dwCopy('{{ $v->username }}', 'Code')" title="Copy code"><i class="bi bi-copy"></i></button>
                    </td>
                    <td class="font-monospace">
                        @if (auth()->user()->hasRole('super_admin'))
                            {{ $v->revealSecret() }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-secondary" onclick="dwCopy('{{ $v->revealSecret() }}', 'PIN')" title="Copy PIN"><i class="bi bi-copy"></i></button>
                        @else
                            ••••••••
                        @endif
                    </td>
                    <td><span class="badge {{ $v->status === 'AVAILABLE' ? 'bg-success' : ($v->status === 'VOIDED' ? 'bg-danger' : 'bg-secondary') }}">{{ $v->status }}</span></td>
                    <td class="small">{{ $v->router_provision_status }}</td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($v->sold_at) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $vouchers->links() }}</div>
</div>
@endsection
