@extends('layouts.admin')
@section('title', 'Customers')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Customer CRM</h2>
            <form method="GET" class="d-flex gap-2 mb-3">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, phone or customer no…">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
            </form>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Customer No</th><th>Name</th><th>Phone</th><th>Email</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($customers as $c)
                        <tr>
                            <td class="font-monospace small">{{ $c->customer_no }}</td>
                            <td class="fw-semibold"><a href="{{ route('admin.customers.show', $c) }}" class="text-decoration-none text-info">{{ $c->full_name }}</a></td>
                            <td class="small">{{ $c->phone ?? '—' }}</td>
                            <td class="small">{{ $c->email ?? '—' }}</td>
                            <td><span class="badge bg-success">{{ $c->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No customers yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $customers->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Add Customer</h2>
            <form method="POST" action="{{ route('admin.customers.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Location</label>
                    <select name="location_id" class="form-select form-select-sm" required>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Full Name</label>
                    <input type="text" name="full_name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Phone</label>
                    <input type="tel" name="phone" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Email</label>
                    <input type="email" name="email" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small">Support Notes</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <button class="btn btn-primary btn-sm w-100">Save Customer</button>
            </form>
        </div>
    </div>
</div>
@endsection
