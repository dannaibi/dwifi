@extends('layouts.admin')
@section('title', 'Voucher Batches')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Voucher Batches</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Batch Code</th><th>Package</th><th>Qty</th><th>Avail / Sold</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td class="font-monospace small fw-semibold">{{ $batch->batch_code }}</td>
                            <td class="small">{{ $batch->package?->name }}</td>
                            <td>{{ $batch->quantity }}</td>
                            <td class="small">{{ $batch->available_count }} / {{ $batch->sold_count }}</td>
                            <td><span class="badge bg-info text-dark">{{ $batch->status }}</span></td>
                            <td class="small text-muted">{{ \App\Support\LocalTime::format($batch->created_at) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.vouchers.batch.show', $batch) }}" class="btn btn-sm btn-outline-primary">View</a>
                                <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => 'a4']) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No batches yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $batches->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        @if (auth()->user()->hasRole('super_admin'))
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Generate Voucher Batch</h2>
            <form method="POST" action="{{ route('admin.vouchers.batches.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Package</label>
                    <select name="package_id" class="form-select form-select-sm" required>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->formattedPrice() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Quantity (1–500)</label>
                        <input type="number" name="quantity" value="20" min="1" max="500" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Prefix</label>
                        <input type="text" name="prefix" value="DW" maxlength="10" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Allocate to Reseller (optional)</label>
                    <select name="reseller_id" class="form-select form-select-sm">
                        <option value="">— Direct Stock —</option>
                        @foreach ($resellers as $r)
                            <option value="{{ $r->id }}">{{ $r->business_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Unused Voucher Expiry (optional)</label>
                    <input type="date" name="expires_at" class="form-control form-control-sm">
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="queue_provisioning" value="1" class="form-check-input" id="qp" checked>
                    <label class="form-check-label small" for="qp">Queue RouterOS provisioning</label>
                </div>
                <button class="btn btn-primary btn-sm w-100 fw-semibold">Generate Batch</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
