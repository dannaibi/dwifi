@extends('layouts.admin')
@section('title', 'Sales Analytics')

@section('content')
@php
    $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    $maxHeat = max(1, collect($heat)->flatten()->max());
    $netKobo = $revenueKobo - $expensesKobo;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">Times shown in {{ config('dwifi.display_timezone') }} · based on settled payments</div>
    <div class="btn-group btn-group-sm" role="group">
        @foreach (['7' => '7 days', '30' => '30 days', '90' => '90 days'] as $k => $label)
            <a href="{{ route('admin.analytics', ['range' => $k]) }}" class="btn {{ (string) $range === (string) $k ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card kpi-card p-3 h-100">
        <div class="small text-muted">Revenue ({{ $range }}d)</div>
        <div class="fs-4 fw-bold text-info" data-count="{{ $revenueKobo / 100 }}" data-prefix="₦" data-decimals="0">₦0</div>
        <div class="small text-muted">{{ $salesCount }} sale(s)</div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card p-3 h-100">
        <div class="small text-muted">Net (Revenue − Expenses)</div>
        <div class="fs-4 fw-bold {{ $netKobo >= 0 ? 'text-success' : 'text-danger' }}">{{ \App\Support\Money::formatKobo($netKobo) }}</div>
        <div class="small text-muted">Expenses {{ \App\Support\Money::formatKobo($expensesKobo) }}</div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card p-3 h-100">
        <div class="small text-muted">Average Ticket</div>
        <div class="fs-4 fw-bold">{{ \App\Support\Money::formatKobo($avgTicketKobo) }}</div>
        <div class="small text-muted">per sale</div>
    </div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card p-3 h-100">
        <div class="small text-muted">Peak Hour</div>
        <div class="fs-4 fw-bold text-warning">
            @if ($peak['count'] > 0) {{ $days[$peak['day']] }} {{ sprintf('%02d:00', $peak['hour']) }} @else — @endif
        </div>
        <div class="small text-muted">{{ $peak['count'] }} sale(s) in that slot</div>
    </div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-graph-up text-info me-1"></i> Daily Revenue</h2>
        <div style="height: 280px;"><canvas id="revChart"></canvas></div>
    </div></div>
    <div class="col-lg-4"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-people text-success me-1"></i> New vs Returning Customers</h2>
        <div style="height: 210px;"><canvas id="custChart"></canvas></div>
        <div class="small text-muted text-center mt-2">By phone number · {{ $newCustomers + $returningCustomers }} buyers in range</div>
    </div></div>
</div>

<div class="row g-3">
    <div class="col-lg-7"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-grid-3x3-gap text-warning me-1"></i> Peak-Hour Heatmap (sales by weekday &amp; hour)</h2>
        <div class="table-responsive">
            <table class="table table-sm mb-0 text-center" style="font-size:.7rem; border-collapse: separate; border-spacing: 2px;">
                <thead>
                    <tr><th></th>@for ($h = 0; $h < 24; $h++)<th class="p-0 fw-normal text-muted">{{ $h }}</th>@endfor</tr>
                </thead>
                <tbody>
                @foreach ($heat as $d => $hours)
                    <tr>
                        <th class="text-muted fw-normal pe-2 text-start">{{ $days[$d] }}</th>
                        @foreach ($hours as $h => $count)
                            @php $a = $count / $maxHeat; @endphp
                            <td title="{{ $days[$d] }} {{ sprintf('%02d:00', $h) }} — {{ $count }} sale(s)"
                                style="width:22px; height:22px; border-radius:4px; background: rgba(6,182,212,{{ $count ? 0.18 + $a * 0.82 : 0.06 }}); color: {{ $a > .55 ? '#fff' : 'inherit' }};">{{ $count ?: '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div></div>
    <div class="col-lg-5"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-trophy text-warning me-1"></i> Top Packages</h2>
        @forelse ($byPackage as $name => $row)
            @php $pct = $revenueKobo > 0 ? round($row['kobo'] / $revenueKobo * 100) : 0; @endphp
            <div class="mb-3">
                <div class="d-flex justify-content-between small">
                    <span class="fw-semibold">{{ $name }}</span>
                    <span>{{ \App\Support\Money::formatKobo($row['kobo']) }} <span class="text-muted">· {{ $row['count'] }}×</span></span>
                </div>
                <div class="progress" style="height:8px; background: var(--dw-hover);">
                    <div class="progress-bar" style="width: {{ $pct }}%; background: linear-gradient(90deg,#06b6d4,#2563eb);"></div>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">No sales in this period yet.</div>
        @endforelse
    </div></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    var labels = @json(array_map(fn ($d) => \Carbon\Carbon::parse($d)->format('d M'), array_keys($daily)));
    var revenue = @json(array_map(fn ($r) => round($r['kobo'] / 100, 2), array_values($daily)));
    var counts = @json(array_map(fn ($r) => $r['count'], array_values($daily)));
    var muted = getComputedStyle(document.documentElement).getPropertyValue('--dw-muted').trim() || '#94a3b8';
    var grid = 'rgba(148,163,184,.15)';

    new Chart(document.getElementById('revChart'), {
        type: 'line',
        data: { labels: labels, datasets: [
            { label: 'Revenue (₦)', data: revenue, borderColor: '#06b6d4', backgroundColor: 'rgba(6,182,212,.16)', fill: true, tension: .35, pointRadius: 2, yAxisID: 'y' },
            { label: 'Sales', data: counts, borderColor: '#a78bfa', borderDash: [5, 4], tension: .35, pointRadius: 0, yAxisID: 'y1' }
        ]},
        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { labels: { color: muted, boxWidth: 10 } } },
            scales: {
                x: { ticks: { color: muted, maxTicksLimit: 10 }, grid: { color: grid } },
                y: { ticks: { color: muted }, grid: { color: grid }, beginAtZero: true },
                y1: { position: 'right', ticks: { color: muted, precision: 0 }, grid: { display: false }, beginAtZero: true }
            } }
    });

    new Chart(document.getElementById('custChart'), {
        type: 'doughnut',
        data: { labels: ['New', 'Returning'], datasets: [{ data: [{{ $newCustomers }}, {{ $returningCustomers }}], backgroundColor: ['#22c55e', '#3b82f6'], borderWidth: 0, hoverOffset: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '64%', plugins: { legend: { position: 'bottom', labels: { color: muted, boxWidth: 10 } } } }
    });
})();
</script>
@endpush
