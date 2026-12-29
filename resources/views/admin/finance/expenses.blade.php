@extends('layouts.admin')
@section('title', 'Expenses')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Operating Expenses</h2>
                <div class="fw-bold text-danger">Total: {{ \App\Support\Money::formatKobo($totalExpensesKobo) }}</div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th><th>Recorded By</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($expenses as $e)
                        <tr>
                            <td class="small text-muted">{{ \App\Support\LocalTime::format($e->incurred_at) }}</td>
                            <td class="small fw-semibold">{{ $e->category }}</td>
                            <td class="small">{{ $e->description }}</td>
                            <td class="fw-bold">{{ \App\Support\Money::formatKobo((int) $e->amount_kobo) }}</td>
                            <td class="small">{{ $e->payer?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No expenses recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $expenses->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Record Expense</h2>
            <form method="POST" action="{{ route('admin.finance.expenses.store') }}">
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
                    <label class="form-label small">Category</label>
                    <select name="category" class="form-select form-select-sm" required>
                        <option value="Starlink / ISP">Starlink / ISP</option>
                        <option value="Power / Fuel / UPS">Power / Fuel / UPS</option>
                        <option value="Hardware / Cabling">Hardware / Cabling</option>
                        <option value="Staff / Operations">Staff / Operations</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Amount (₦)</label>
                    <input type="number" step="0.01" name="amount_naira" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Description</label>
                    <textarea name="description" rows="2" class="form-control form-control-sm" required></textarea>
                </div>
                <button class="btn btn-primary btn-sm w-100">Save Expense</button>
            </form>
        </div>
    </div>
</div>
@endsection
