@extends('layouts.admin')
@section('title', 'Voucher Batches')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Voucher Batches</h2>
                @if (auth()->user()->hasRole('super_admin') && $batches->total() > 0)
                    <form method="POST" action="{{ route('admin.vouchers.purge-all') }}" data-confirm="Delete ALL vouchers and ALL batches from the database and MikroTik router? Active voucher users will be disconnected. This cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3 me-1"></i>Delete All Vouchers</button>
                    </form>
                @endif
            </div>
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
                            <td>
                                <span class="badge {{ $batch->status === 'FREE' ? 'bg-success' : 'bg-info text-dark' }}">{{ $batch->status }}</span>
                            </td>
                            <td class="small text-muted">{{ \App\Support\LocalTime::format($batch->created_at) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.vouchers.batch.show', $batch) }}" class="btn btn-sm btn-outline-primary">View</a>
                                <a href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => 'a4']) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                                @if (auth()->user()->hasRole('super_admin'))
                                    <form method="POST" action="{{ route('admin.vouchers.batch.destroy', $batch) }}" class="d-inline" data-confirm="Delete batch {{ $batch->batch_code }} and all {{ $batch->quantity }} voucher(s) in it?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete batch"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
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

    <div class="col-lg-4 d-flex flex-column gap-3">
        @if (auth()->user()->hasRole('super_admin'))
        <div class="card p-3 border-success border-opacity-50">
            <h2 class="h6 fw-bold mb-1 text-success"><i class="bi bi-gift-fill me-1"></i> Issue Free Voucher</h2>
            <p class="small text-muted mb-3">Create complimentary ₦0 single-PIN voucher(s) for VIP guests, staff, or promos.</p>
            <form method="POST" action="{{ route('admin.vouchers.free.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Speed / Duration Plan</label>
                    <select name="package_id" class="form-select form-select-sm" required>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->formattedValidity() }} · {{ $pkg->formattedSpeed() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Quantity (1–100)</label>
                        <input type="number" name="quantity" value="1" min="1" max="100" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Prefix</label>
                        <input type="text" name="prefix" value="FREE" maxlength="10" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Recipient / Reason (optional)</label>
                    <input type="text" name="note" maxlength="120" placeholder="e.g. VIP Guest, Staff, Promo" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small">Unused Expiry Date (optional)</label>
                    <input type="date" name="expires_at" class="form-control form-control-sm">
                </div>
                <button class="btn btn-success btn-sm w-100 fw-semibold"><i class="bi bi-gift me-1"></i> Create Free Voucher</button>
            </form>
        </div>

        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Generate Paid Voucher Batch</h2>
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
