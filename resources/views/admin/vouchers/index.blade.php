@extends('layouts.admin')
@section('title', 'Vouchers')

@section('content')
<div class="card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" class="row g-2 flex-grow-1">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search Voucher PIN..." class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach (['AVAILABLE', 'SOLD', 'ACTIVE', 'EXPIRED', 'VOIDED'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-primary">Filter</button>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->hasRole('super_admin'))
                <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#freeVoucherModal">
                    <i class="bi bi-gift-fill me-1"></i>Add Free Voucher
                </button>
            @endif
            <a href="{{ route('admin.vouchers.export') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
            @if (auth()->user()->hasRole('super_admin') && $totalVouchers > 0)
                <form method="POST" action="{{ route('admin.vouchers.purge-all') }}" class="d-inline" data-confirm="Delete ALL {{ $totalVouchers }} voucher(s) and ALL batches from the database and MikroTik router? Active users will be disconnected. This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3 me-1"></i>Delete All Vouchers</button>
                </form>
            @endif
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Voucher PIN</th><th>Package</th><th>Batch</th><th>Status</th><th>Router</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
            @forelse ($vouchers as $v)
                <tr>
                    <td class="font-monospace fw-semibold">
                        {{ $v->username }}
                        <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-secondary" onclick="dwCopy('{{ $v->username }}', 'Voucher PIN')" title="Copy PIN"><i class="bi bi-copy"></i></button>
                        @if ($v->batch?->status === 'FREE' || str_starts_with((string) $v->status_reason, 'FREE'))
                            <span class="badge bg-success ms-1">FREE</span>
                        @endif
                    </td>
                    <td class="small">{{ $v->package?->name }}</td>
                    <td class="small font-monospace">{{ $v->batch?->batch_code }}</td>
                    <td><span class="badge {{ $v->status === 'AVAILABLE' ? 'bg-success' : ($v->status === 'VOIDED' ? 'bg-danger' : 'bg-secondary') }}">{{ $v->status }}</span></td>
                    <td class="small">{{ $v->router_provision_status }}</td>
                    <td class="text-end">
                        @if ($v->status !== 'VOIDED' && auth()->user()->hasRole('super_admin'))
                            <form method="POST" action="{{ route('admin.vouchers.void', $v) }}" class="d-inline" data-confirm="Void voucher {{ $v->username }}? This will disconnect it from the router.">
                                @csrf
                                <input type="hidden" name="reason" value="Voided by admin from voucher list">
                                <button class="btn btn-sm btn-outline-danger">Void</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No vouchers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $vouchers->links() }}</div>
</div>
@endsection

@if (auth()->user()->hasRole('super_admin'))
@push('modals')
<div class="modal fade" id="freeVoucherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.vouchers.free.store') }}" class="modal-content">
            @csrf
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold text-success"><i class="bi bi-gift-fill me-2"></i>Issue Free Voucher</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Plan (Speed &amp; Duration)</label>
                    <select name="package_id" class="form-select" required>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->formattedValidity() }} · {{ $pkg->formattedSpeed() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Quantity (1–100)</label>
                        <input type="number" name="quantity" value="1" min="1" max="100" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Prefix</label>
                        <input type="text" name="prefix" value="FREE" maxlength="10" class="form-control">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Recipient / Note (optional)</label>
                    <input type="text" name="note" maxlength="120" placeholder="e.g. VIP Guest, Staff, Promo" class="form-control">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Unused Expiry Date (optional)</label>
                    <input type="date" name="expires_at" class="form-control">
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-25">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold px-3"><i class="bi bi-gift me-1"></i>Create Free Voucher</button>
            </div>
        </form>
    </div>
</div>
@endpush
@endif
