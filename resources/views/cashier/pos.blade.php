@extends('layouts.admin')
@section('title', 'Cashier POS')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        @if (! $openShift)
            <div class="card p-4 text-center">
                <h2 class="h5 fw-bold mb-2">No Open Cashier Shift</h2>
                <p class="small text-muted mb-3">Record your opening cash float to begin issuing walk-in vouchers.</p>
                <form method="POST" action="{{ route('cashier.shift.open') }}" class="d-inline-flex gap-2 justify-content-center">
                    @csrf
                    <input type="number" step="0.01" name="opening_float_naira" value="0" class="form-control" style="max-width:180px;" placeholder="Opening Float (₦)" required>
                    <button class="btn btn-primary fw-semibold">Open Shift</button>
                </form>
            </div>
        @else
            <div class="card p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="badge bg-success">SHIFT OPEN</span>
                        <span class="small text-muted ms-2">Opened: {{ \App\Support\LocalTime::format($openShift->opened_at) }}</span>
                    </div>
                    <div class="fw-bold">Expected Cash: {{ \App\Support\Money::formatKobo($shiftCashTotal) }}</div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <h2 class="h6 fw-bold mb-0">Sell Walk-In Package</h2>
                    <span class="small text-muted d-none d-md-inline"><kbd class="dw-kbd">1</kbd>–<kbd class="dw-kbd">9</kbd> quick Cash sale</span>
                </div>
                <div class="row g-3">
                    @foreach ($packages as $idx => $pkg)
                        <div class="col-sm-6">
                            <form method="POST" action="{{ route('cashier.sell') }}" class="card kpi-card p-3 h-100 pos-pkg-form" data-hotkey="{{ $idx < 9 ? $idx + 1 : '' }}" data-pkg-name="{{ $pkg->name }}" data-pkg-price="{{ $pkg->formattedPrice() }}">
                                @csrf
                                <input type="hidden" name="package_id" value="{{ $pkg->id }}">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <div class="fw-bold d-flex align-items-center gap-2">
                                            @if ($idx < 9)
                                                <kbd class="dw-kbd d-none d-md-inline">{{ $idx + 1 }}</kbd>
                                            @endif
                                            <span>{{ $pkg->name }}</span>
                                        </div>
                                        <div class="small text-muted mt-1"><i class="bi bi-clock"></i> {{ $pkg->formattedValidity() }} · <i class="bi bi-speedometer"></i> {{ $pkg->formattedSpeed() }}</div>
                                    </div>
                                    <span class="badge rounded-pill bg-info bg-opacity-25 text-info fs-6 fw-bold">{{ $pkg->formattedPrice() }}</span>
                                </div>
                                <input type="tel" name="customer_phone" class="form-control form-control-sm mb-3" placeholder="Customer phone (optional)">
                                <div class="d-flex gap-2 mt-auto">
                                    <button type="submit" name="channel" value="cash" class="btn btn-success flex-grow-1 fw-semibold py-2"><i class="bi bi-cash me-1"></i>Cash</button>
                                    <button type="submit" name="channel" value="pos" class="btn btn-outline-info flex-grow-1 fw-semibold py-2"><i class="bi bi-credit-card me-1"></i>POS</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card p-3 mt-3">
            <h2 class="h6 fw-bold mb-3">My Recent Sales</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Receipt</th><th>Package</th><th>Voucher</th><th>Channel</th><th>Amount</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse ($recentSales as $sale)
                        <tr>
                            <td class="font-monospace small">{{ $sale->receipt_no }}</td>
                            <td class="small">{{ $sale->voucher?->package?->name }}</td>
                            <td class="font-monospace small">{{ $sale->voucher?->username }}</td>
                            <td class="small">{{ $sale->payment?->method?->name }}</td>
                            <td class="fw-semibold">{{ \App\Support\Money::formatKobo((int) $sale->sale_price_kobo) }}</td>
                            <td class="text-end"><a href="{{ route('cashier.receipt', $sale) }}" target="_blank" class="btn btn-sm btn-outline-dark">Receipt</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No sales recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if ($openShift)
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-2">Close Shift &amp; Reconcile Cash</h2>
            <p class="small text-muted">Count physical cash in the drawer. POS totals are reconciled separately.</p>
            <div class="bg-light rounded p-2 mb-3 small d-flex justify-content-between">
                <span>Expected Cash</span>
                <strong>{{ \App\Support\Money::formatKobo($shiftCashTotal) }}</strong>
            </div>
            <form method="POST" action="{{ route('cashier.shift.close') }}" data-confirm="Close this shift and lock cash totals?">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Counted Cash (₦)</label>
                    <input type="number" step="0.01" name="counted_cash_naira" class="form-control" required>
                </div>
                <button class="btn btn-danger w-100 fw-semibold">Close Shift</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
        if (e.key >= '1' && e.key <= '9') {
            var form = document.querySelector('.pos-pkg-form[data-hotkey="' + e.key + '"]');
            if (!form) return;
            e.preventDefault();
            var cashBtn = form.querySelector('button[value="cash"]');
            form.dataset.confirm = 'Quick Cash sale: ' + form.dataset.pkgName + ' (' + form.dataset.pkgPrice + ')?';
            form.dataset.confirmed = '';
            // Ensure hidden channel=cash is submitted via requestSubmit(cashBtn)
            if (cashBtn && form.requestSubmit) {
                form.requestSubmit(cashBtn);
            }
        }
    });
})();
</script>
@endpush
