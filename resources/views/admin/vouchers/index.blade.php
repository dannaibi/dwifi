@extends('layouts.admin')
@section('title', 'Vouchers')

@section('content')
<div class="card p-3">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search voucher username..." class="form-control form-control-sm">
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
        <div class="col-auto ms-auto">
            <a href="{{ route('admin.vouchers.export') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Username</th><th>Package</th><th>Batch</th><th>Status</th><th>Router</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
            @forelse ($vouchers as $v)
                <tr>
                    <td class="font-monospace fw-semibold">{{ $v->username }}</td>
                    <td class="small">{{ $v->package?->name }}</td>
                    <td class="small font-monospace">{{ $v->batch?->batch_code }}</td>
                    <td><span class="badge {{ $v->status === 'AVAILABLE' ? 'bg-success' : ($v->status === 'VOIDED' ? 'bg-danger' : 'bg-secondary') }}">{{ $v->status }}</span></td>
                    <td class="small">{{ $v->router_provision_status }}</td>
                    <td class="text-end">
                        @if ($v->status !== 'VOIDED' && auth()->user()->hasRole('super_admin'))
                            <form method="POST" action="{{ route('admin.vouchers.void', $v) }}" class="d-inline" data-confirm="Void voucher {{ $v->username }}? This cannot be undone.">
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
