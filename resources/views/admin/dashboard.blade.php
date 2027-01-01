@extends('layouts.admin')
@section('title', 'Dashboard')

@push('styles')
<style>
    .topo-card {
        background: radial-gradient(circle at 30% 20%, rgba(14, 116, 144, 0.35) 0%, rgba(11, 18, 32, 0.9) 62%, rgba(2, 6, 23, 0.96) 100%) !important;
        border: 1px solid rgba(56, 189, 248, 0.3) !important;
        overflow: hidden;
        position: relative;
    }
    .topo-stage {
        position: relative;
        width: 100%;
        height: 400px;
    }
    #topology-3d {
        width: 100%;
        height: 100%;
        display: block;
        cursor: grab;
        touch-action: none;
    }
    #topology-3d:active { cursor: grabbing; }
    .topo-labels {
        position: absolute;
        inset: 0;
        pointer-events: none;
        overflow: hidden;
        z-index: 2;
    }
    .node-label {
        position: absolute;
        transform: translate(-50%, -140%);
        background: rgba(2, 6, 23, 0.78);
        border: 1px solid rgba(148, 163, 184, 0.3);
        color: #f8fafc;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        white-space: nowrap;
        box-shadow: 0 4px 12px rgba(0,0,0,.4);
        transition: opacity .15s;
    }
    .topo-overlay {
        position: absolute;
        top: 14px;
        left: 16px;
        right: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        pointer-events: none;
        z-index: 3;
    }
    .topo-overlay .controls { pointer-events: auto; }
    .topo-legend {
        position: absolute;
        bottom: 12px;
        left: 16px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        font-size: 11px;
        color: #cbd5e1;
        background: rgba(2, 6, 23, 0.7);
        backdrop-filter: blur(8px);
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.22);
        pointer-events: none;
        z-index: 3;
    }
    .legend-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 4px; }
    .topo-hint {
        position: absolute;
        bottom: 14px;
        right: 16px;
        font-size: 11px;
        color: #94a3b8;
        pointer-events: none;
        z-index: 3;
    }
</style>
@endpush

@section('content')
{{-- KPI Cards (animated counters) --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium">Sales Today</div>
                    <div class="fs-4 fw-bold text-info mt-1" data-count="{{ $stats['sales_today_kobo'] / 100 }}" data-prefix="₦" data-decimals="0">{{ \App\Support\Money::formatKobo($stats['sales_today_kobo']) }}</div>
                    <div class="small text-muted mt-1">Lifetime: {{ \App\Support\Money::formatKobo($stats['total_sales_kobo']) }}</div>
                </div>
                <span class="kpi-icon bg-info bg-opacity-25 text-info"><i class="bi bi-cash-coin"></i></span>
            </div>
            <canvas class="mt-2 dw-spark" data-spark='@json($sparkRevenue)' data-color="#06b6d4" height="34"></canvas>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium">Available Vouchers</div>
                    <div class="fs-4 fw-bold text-success mt-1" data-count="{{ $stats['available_vouchers'] }}">{{ number_format($stats['available_vouchers']) }}</div>
                    <div class="small text-muted mt-1">Active Sessions: <strong data-count="{{ $stats['active_sessions'] }}">{{ number_format($stats['active_sessions']) }}</strong></div>
                </div>
                <span class="kpi-icon bg-success bg-opacity-25 text-success"><i class="bi bi-ticket-perforated"></i></span>
            </div>
            <canvas class="mt-2 dw-spark" data-spark='@json($sparkSales)' data-color="#22c55e" height="34"></canvas>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium">Pending Transfers</div>
                    <div class="fs-4 fw-bold {{ $stats['pending_transfers'] > 0 ? 'text-warning' : 'text-white' }} mt-1">{{ $stats['pending_transfers'] }}</div>
                    <div class="small text-muted mt-1">Bank verification desk</div>
                </div>
                <span class="kpi-icon bg-warning bg-opacity-25 text-warning"><i class="bi bi-bank"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium">Queues &amp; Sync</div>
                    <div class="fs-4 fw-bold text-white mt-1">{{ $stats['queued_commands'] }} <span class="fs-6 text-muted fw-normal">router</span> · {{ $stats['pending_sync'] }} <span class="fs-6 text-muted fw-normal">sync</span></div>
                    <div class="small text-muted mt-1">Pending outbox events</div>
                </div>
                <span class="kpi-icon bg-primary bg-opacity-25 text-primary"><i class="bi bi-cloud-check"></i></span>
            </div>
        </div>
    </div>
</div>

{{-- Live router widget (polls MikroTik every 5s) --}}
@if (auth()->user()->hasRole(['super_admin', 'network_admin']))
<div class="card p-3 mb-4" id="router-widget">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-cpu text-success me-1"></i> Live Router Health
            <span class="small text-muted fw-normal ms-2" id="rw-meta">connecting…</span></h2>
        <span class="badge rounded-pill bg-secondary" id="rw-status">…</span>
    </div>
    <div class="row g-3 text-center">
        <div class="col-6 col-md-3"><div class="small text-muted">CPU load</div><div class="fs-3 fw-bold" id="rw-cpu"><span class="dw-skeleton d-inline-block" style="width:60px;height:30px"></span></div><div class="progress mt-1" style="height:5px;background:var(--dw-hover)"><div class="progress-bar bg-info" id="rw-cpu-bar" style="width:0"></div></div></div>
        <div class="col-6 col-md-3"><div class="small text-muted">Free memory</div><div class="fs-3 fw-bold" id="rw-mem"><span class="dw-skeleton d-inline-block" style="width:60px;height:30px"></span></div><div class="progress mt-1" style="height:5px;background:var(--dw-hover)"><div class="progress-bar bg-success" id="rw-mem-bar" style="width:0"></div></div></div>
        <div class="col-6 col-md-3"><div class="small text-muted">WAN ↓ / ↑</div><div class="fs-5 fw-bold mt-1" id="rw-wan"><span class="dw-skeleton d-inline-block" style="width:110px;height:24px"></span></div><canvas id="rw-spark" height="34" class="mt-1 w-100"></canvas></div>
        <div class="col-6 col-md-3"><div class="small text-muted">Uptime · RouterOS</div><div class="fs-6 fw-bold mt-2" id="rw-up">—</div><div class="small text-muted" id="rw-ver">—</div></div>
    </div>
</div>
@endif

{{-- Interactive 3D Network Topology (Three.js + Custom Orbit Controller + 3D Labels) --}}
<div class="card topo-card mb-4">
    <div class="topo-overlay">
        <div>
            <div class="fw-bold d-flex align-items-center gap-2 text-white">
                <i class="bi bi-diagram-3 text-info"></i>
                <span>Live 3D Network Topology</span>
                <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50" style="font-size:10px;">INTERACTIVE 3D</span>
            </div>
            <div class="small text-muted">Starlink / WAN &rarr; MikroTik hAP ax3 &rarr; Ruijie &amp; WAVLINK APs &rarr; Edge Server</div>
        </div>
        <div class="controls d-flex gap-2">
            <button type="button" id="topo-toggle-spin" class="btn btn-sm btn-outline-info">
                <i class="bi bi-pause-fill"></i> Auto-Rotate
            </button>
            <button type="button" id="topo-reset" class="btn btn-sm btn-outline-light">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
            </button>
        </div>
    </div>

    <div class="topo-stage" id="topo-stage">
        <canvas id="topology-3d"></canvas>
        <div class="topo-labels" id="topo-labels">
            <div id="topo-lazy-overlay" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;background:radial-gradient(circle at center,rgba(6,182,212,.14),rgba(15,23,42,.55));pointer-events:auto;text-align:center;padding:16px;">
                <div style="font-size:13px;color:#cbd5e1;max-width:420px;">
                    <i class="bi bi-diagram-3-fill text-info me-1"></i>
                    Lite Mode active &mdash; 3D WebGL engine is paused on initial load to keep the dashboard fast.
                </div>
                <button type="button" id="topo-launch-btn" class="btn btn-sm btn-info fw-semibold px-3">
                    <i class="bi bi-box me-1"></i> Launch Interactive 3D Topology
                </button>
            </div>
        </div>
    </div>

    <div class="topo-legend">
        <span><span class="legend-dot" style="background:#38bdf8;"></span>WAN / Starlink</span>
        <span><span class="legend-dot" style="background:{{ ($routers->first()?->status ?? 'OFFLINE') === 'ONLINE' ? '#22c55e' : '#f43f5e' }};"></span>hAP ax3 ({{ $routers->first()?->status ?? 'OFFLINE' }})</span>
        <span><span class="legend-dot" style="background:#a78bfa;"></span>Ruijie AP</span>
        <span><span class="legend-dot" style="background:#f59e0b;"></span>WAVLINK AP</span>
        <span><span class="legend-dot" style="background:#06b6d4;"></span>Edge Server</span>
    </div>
    <div class="topo-hint d-none d-md-block">Drag to rotate · Scroll to zoom</div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-clock-history text-info me-1"></i> Recent Payments <span class="small text-muted fw-normal ms-2"><span class="pulse-dot me-1"></span><span id="dw-live-indicator">live</span></span></h2>
                <a href="{{ route('admin.finance.payments') }}" class="small text-info text-decoration-none">View all &rarr;</a>
            </div>
            <div class="table-responsive" id="recent-payments-live" data-live="45">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Order No</th>
                            <th>Package</th>
                            <th>Channel</th>
                            <th>Amount</th>
                            <th>Voucher</th>
                            <th>Status</th>
                            <th>Time (Lagos)</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($recentPayments as $p)
                        <tr data-key="p{{ $p->id }}-{{ $p->status }}">
                            <td class="font-monospace small">{{ $p->order_no }}</td>
                            <td>{{ $p->package?->name ?? '—' }}</td>
                            <td>{{ $p->method?->name ?? '—' }}</td>
                            <td class="fw-semibold text-info">{{ $p->formattedAmount() }}</td>
                            <td class="font-monospace small">
                                @if ($p->fulfilledVoucher)
                                    <span>{{ $p->fulfilledVoucher->username }}</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-info" onclick="dwCopy('{{ $p->fulfilledVoucher->username }}', 'Voucher')" title="Copy"><i class="bi bi-copy"></i></button>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $p->status === 'SUCCESS' ? 'bg-success' : ($p->status === 'FAILED' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                    {{ $p->status }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ \App\Support\LocalTime::format($p->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No payments recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-pie-chart text-info me-1"></i> Revenue by Channel</h2>
            @if ($channelTotals->isNotEmpty())
                <div style="height: 190px; position: relative;">
                    <canvas id="channelChart"></canvas>
                </div>
            @endif
            <div class="mt-2">
                @forelse ($channelTotals as $ch)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div class="fw-semibold small">{{ $ch->name }}</div>
                            <div class="text-muted" style="font-size:.75rem;">{{ $ch->tx_count }} transactions</div>
                        </div>
                        <div class="fw-bold text-info">{{ \App\Support\Money::formatKobo((int) $ch->total_kobo) }}</div>
                    </div>
                @empty
                    <div class="small text-muted py-3 text-center">No settled transactions yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-router text-success me-1"></i> Router Health</h2>
                <a href="{{ route('admin.network.routers') }}" class="small text-info text-decoration-none">Manage &rarr;</a>
            </div>
            @foreach ($routers as $r)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <div class="fw-semibold small d-flex align-items-center gap-2">
                            @if ($r->status === 'ONLINE') <span class="pulse-dot"></span> @endif
                            <span>{{ $r->name }}</span>
                        </div>
                        <div class="text-muted" style="font-size:.75rem;">{{ $r->management_host }} · {{ $r->model }} · {{ $r->routeros_version }}</div>
                    </div>
                    <span class="badge rounded-pill {{ $r->status === 'ONLINE' ? 'bg-success' : ($r->status === 'LAB' ? 'bg-info text-dark' : 'bg-secondary') }}">{{ $r->status }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="/vendor/chartjs/chart.umd.min.js"></script>

<script>
// 0. Sparklines (KPI cards) + live router widget
(function () {
    function spark(canvas, data, color) {
        if (!canvas || !data || !data.length) return;
        var dpr = window.devicePixelRatio || 1, w = canvas.clientWidth || 160, h = canvas.height;
        canvas.width = w * dpr; canvas.height = h * dpr; canvas.style.width = '100%'; canvas.style.height = h + 'px';
        var c = canvas.getContext('2d'); c.scale(dpr, dpr); c.clearRect(0, 0, w, h);
        var max = Math.max.apply(null, data), min = Math.min.apply(null, data), range = (max - min) || 1, step = w / Math.max(1, data.length - 1);
        function y(v) { return h - 4 - ((v - min) / range) * (h - 8); }
        var g = c.createLinearGradient(0, 0, 0, h); g.addColorStop(0, color + '55'); g.addColorStop(1, color + '00');
        c.beginPath(); data.forEach(function (v, i) { i ? c.lineTo(i * step, y(v)) : c.moveTo(0, y(v)); });
        c.lineTo(w, h); c.lineTo(0, h); c.closePath(); c.fillStyle = g; c.fill();
        c.beginPath(); data.forEach(function (v, i) { i ? c.lineTo(i * step, y(v)) : c.moveTo(0, y(v)); });
        c.strokeStyle = color; c.lineWidth = 2; c.stroke();
    }
    document.querySelectorAll('.dw-spark').forEach(function (cv) { spark(cv, JSON.parse(cv.dataset.spark || '[]'), cv.dataset.color || '#06b6d4'); });

    var widget = document.getElementById('router-widget');
    if (!widget) return;
    var wanHist = [];
    function bps(v) { if (v >= 1e6) return (v / 1e6).toFixed(1) + ' Mbps'; if (v >= 1e3) return (v / 1e3).toFixed(0) + ' kbps'; return v + ' bps'; }
    function poll() {
        if (document.hidden) return;
        fetch(@json(route('admin.api.router-stats')), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var badge = document.getElementById('rw-status');
                if (!d.ok) { badge.textContent = 'UNREACHABLE'; badge.className = 'badge rounded-pill bg-danger'; document.getElementById('rw-meta').textContent = 'router did not respond'; return; }
                badge.textContent = d.status || 'ONLINE'; badge.className = 'badge rounded-pill ' + (d.status === 'ONLINE' ? 'bg-success' : 'bg-info text-dark');
                document.getElementById('rw-meta').textContent = (d.name || '') + ' · updated ' + new Date().toLocaleTimeString();
                document.getElementById('rw-cpu').textContent = d.cpu_load + '%';
                document.getElementById('rw-cpu-bar').style.width = d.cpu_load + '%';
                document.getElementById('rw-cpu-bar').className = 'progress-bar ' + (d.cpu_load > 80 ? 'bg-danger' : d.cpu_load > 50 ? 'bg-warning' : 'bg-info');
                document.getElementById('rw-mem').textContent = d.free_memory_pct + '%';
                document.getElementById('rw-mem-bar').style.width = d.free_memory_pct + '%';
                document.getElementById('rw-wan').textContent = '↓ ' + bps(d.wan_rx_bps || 0) + '  ↑ ' + bps(d.wan_tx_bps || 0);
                document.getElementById('rw-up').textContent = d.uptime || '—';
                document.getElementById('rw-ver').textContent = (d.board || '') + ' · v' + (d.version || '');
                wanHist.push(d.wan_rx_bps || 0); if (wanHist.length > 30) wanHist.shift();
                spark(document.getElementById('rw-spark'), wanHist, '#38bdf8');
            }).catch(function () {});
    }
    poll(); setInterval(poll, 30000);
})();
</script>

<script>
// 1. Revenue by Channel Chart (Dark theme)
@if ($channelTotals->isNotEmpty())
(function () {
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('channelChart'), {
        type: 'doughnut',
        data: {
            labels: @json($channelTotals->pluck('name')),
            datasets: [{
                data: @json($channelTotals->pluck('total_kobo')->map(fn($v) => round($v / 100, 2))),
                backgroundColor: ['#06b6d4', '#22c55e', '#3b82f6', '#f59e0b'],
                borderWidth: 0,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: {
                legend: { position: 'bottom', labels: { color: '#cbd5e1', boxWidth: 10, font: { size: 11 } } }
            }
        }
    });
})();
@endif

// 2. Rock-Solid Three.js 3D Network Topology (click-to-load so dashboard stays ultra-light!)
function initDwTopology3D() {
    const stage = document.getElementById('topo-stage');
    const canvas = document.getElementById('topology-3d');
    const labelsLayer = document.getElementById('topo-labels');
    labelsLayer.innerHTML = '';

    if (typeof THREE === 'undefined') {
        labelsLayer.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#94a3b8;font-size:13px;">3D view requires WebGL / Three.js</div>';
        return;
    }

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.setSize(stage.clientWidth, stage.clientHeight);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, stage.clientWidth / stage.clientHeight, 0.1, 100);

    // Custom smooth spherical orbit camera (works on every mouse & touch device!)
    let targetTheta = 0.35, theta = 0.35;
    let targetPhi = 1.12, phi = 1.12;
    let targetRadius = 13.5, radius = 13.5;
    let autoRotate = true;
    let dragging = false, lastX = 0, lastY = 0;

    function updateCamera() {
        theta += (targetTheta - theta) * 0.08;
        phi += (targetPhi - phi) * 0.08;
        radius += (targetRadius - radius) * 0.08;
        camera.position.set(
            radius * Math.sin(phi) * Math.sin(theta),
            radius * Math.cos(phi),
            radius * Math.sin(phi) * Math.cos(theta)
        );
        camera.lookAt(0, 0.2, 0);
    }

    canvas.addEventListener('pointerdown', e => {
        dragging = true; lastX = e.clientX; lastY = e.clientY;
        canvas.setPointerCapture(e.pointerId);
    });
    canvas.addEventListener('pointermove', e => {
        if (!dragging) return;
        const dx = e.clientX - lastX, dy = e.clientY - lastY;
        lastX = e.clientX; lastY = e.clientY;
        targetTheta -= dx * 0.008;
        targetPhi = Math.max(0.35, Math.min(1.48, targetPhi - dy * 0.008));
    });
    canvas.addEventListener('pointerup', () => { dragging = false; });
    canvas.addEventListener('pointercancel', () => { dragging = false; });
    canvas.addEventListener('wheel', e => {
        e.preventDefault();
        targetRadius = Math.max(6.5, Math.min(22, targetRadius + e.deltaY * 0.01));
    }, { passive: false });

    // Lighting
    scene.add(new THREE.AmbientLight(0xffffff, 0.72));
    const keyLight = new THREE.DirectionalLight(0x38bdf8, 1.5);
    keyLight.position.set(8, 12, 8);
    scene.add(keyLight);
    const fillLight = new THREE.PointLight(0x22c55e, 1.2, 22);
    fillLight.position.set(0, 1.5, 0);
    scene.add(fillLight);

    // Subtle floor grid
    const grid = new THREE.GridHelper(22, 22, 0x0ea5e9, 0x1e293b);
    grid.position.y = -2.2;
    grid.material.opacity = 0.4;
    grid.material.transparent = true;
    scene.add(grid);

    const routerOnline = @json(($routers->first()?->status ?? 'OFFLINE') === 'ONLINE');
    const routerLabelText = @json(($routers->first()?->identity ?: 'hAP ax3') . ' (' . ($routers->first()?->status ?? 'OFFLINE') . ')');

    const trackedLabels = [];

    function makeNode(pos, color, geometry, labelText) {
        const group = new THREE.Group();
        group.position.copy(pos);

        const mesh = new THREE.Mesh(
            geometry,
            new THREE.MeshStandardMaterial({
                color, emissive: color, emissiveIntensity: 0.45,
                metalness: 0.35, roughness: 0.25
            })
        );
        group.add(mesh);

        const ring = new THREE.Mesh(
            new THREE.RingGeometry(0.72, 0.9, 32),
            new THREE.MeshBasicMaterial({ color, side: THREE.DoubleSide, transparent: true, opacity: 0.45 })
        );
        ring.rotation.x = -Math.PI / 2;
        ring.position.y = -0.62;
        group.add(ring);

        scene.add(group);

        const el = document.createElement('div');
        el.className = 'node-label';
        el.textContent = labelText;
        el.style.borderColor = '#' + color.toString(16).padStart(6, '0');
        labelsLayer.appendChild(el);
        trackedLabels.push({ el, group });

        return { group, mesh, ring };
    }

    const wanPos     = new THREE.Vector3(0, 2.7, -3.2);
    const routerPos  = new THREE.Vector3(0, 0.25, 0);
    const ruijiePos  = new THREE.Vector3(-4.2, -0.4, 1.5);
    const wavlinkPos = new THREE.Vector3(4.2, -0.4, 1.5);
    const serverPos  = new THREE.Vector3(0, -0.8, 3.8);

    const wanNode     = makeNode(wanPos, 0x38bdf8, new THREE.SphereGeometry(0.68, 28, 28), 'WAN / Starlink');
    const routerNode  = makeNode(routerPos, routerOnline ? 0x22c55e : 0xf43f5e, new THREE.BoxGeometry(1.55, 0.56, 1.15), routerLabelText);
    const ruijieNode  = makeNode(ruijiePos, 0xa78bfa, new THREE.CylinderGeometry(0.65, 0.65, 0.28, 28), 'Ruijie AP');
    const wavlinkNode = makeNode(wavlinkPos, 0xf59e0b, new THREE.CylinderGeometry(0.65, 0.65, 0.28, 28), 'WAVLINK AP');
    const serverNode  = makeNode(serverPos, 0x06b6d4, new THREE.BoxGeometry(0.95, 1.15, 0.95), 'Edge Server');

    // Links & glowing moving data packets
    const links = [
        [wanPos, routerPos, 0x38bdf8],
        [routerPos, ruijiePos, 0xa78bfa],
        [routerPos, wavlinkPos, 0xf59e0b],
        [routerPos, serverPos, 0x06b6d4],
    ];
    const packets = [];
    links.forEach(([a, b, color], idx) => {
        const lineGeo = new THREE.BufferGeometry().setFromPoints([a, b]);
        scene.add(new THREE.Line(lineGeo, new THREE.LineBasicMaterial({ color, transparent: true, opacity: 0.78 })));

        for (let p = 0; p < 2; p++) {
            const pkt = new THREE.Mesh(
                new THREE.SphereGeometry(0.11, 12, 12),
                new THREE.MeshBasicMaterial({ color: 0xffffff })
            );
            scene.add(pkt);
            packets.push({ mesh: pkt, from: a, to: b, speed: 0.42 + idx * 0.06, offset: p * 0.5 });
        }
    });

    // Orbiting Wi-Fi client particles around APs
    const clients = [];
    [ruijiePos, wavlinkPos].forEach((apPos, apIdx) => {
        const col = apIdx === 0 ? 0xc4b5fd : 0xfcd34d;
        for (let i = 0; i < 6; i++) {
            const c = new THREE.Mesh(
                new THREE.SphereGeometry(0.1, 10, 10),
                new THREE.MeshBasicMaterial({ color: col })
            );
            scene.add(c);
            clients.push({ mesh: c, center: apPos, angle: (i / 6) * Math.PI * 2, radius: 1.55 + (i % 2) * 0.45, speed: 0.58 + (i % 3) * 0.12 });
        }
    });

    // Controls UI
    const spinBtn = document.getElementById('topo-toggle-spin');
    spinBtn.addEventListener('click', () => {
        autoRotate = !autoRotate;
        spinBtn.innerHTML = autoRotate
            ? '<i class="bi bi-pause-fill"></i> Auto-Rotate'
            : '<i class="bi bi-play-fill"></i> Auto-Rotate';
    });
    document.getElementById('topo-reset').addEventListener('click', () => {
        targetTheta = 0.35; targetPhi = 1.12; targetRadius = 13.5;
    });

    function onResize() {
        const w = stage.clientWidth, h = stage.clientHeight;
        if (w <= 0 || h <= 0) return;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    }
    window.addEventListener('resize', onResize);

    const projVec = new THREE.Vector3();
    const clock = new THREE.Clock();
    let inView = true;
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(entries => { inView = entries[0].isIntersecting; }, { threshold: 0.05 }).observe(stage);
    }

    function animate() {
        requestAnimationFrame(animate);
        if (document.hidden || !inView) return;
        const t = clock.getElapsedTime();

        if (autoRotate && !dragging) {
            targetTheta += 0.0032;
        }
        updateCamera();

        wanNode.group.position.y = wanPos.y + Math.sin(t * 1.4) * 0.14;
        routerNode.ring.scale.setScalar(1 + Math.sin(t * 2.6) * 0.11);
        ruijieNode.ring.scale.setScalar(1 + Math.sin(t * 2.1 + 1) * 0.12);
        wavlinkNode.ring.scale.setScalar(1 + Math.sin(t * 2.1 + 2) * 0.12);

        packets.forEach(p => {
            const u = (t * p.speed + p.offset) % 1;
            p.mesh.position.lerpVectors(p.from, p.to, u);
        });

        clients.forEach(cl => {
            const a = cl.angle + t * cl.speed;
            cl.mesh.position.set(
                cl.center.x + Math.cos(a) * cl.radius,
                cl.center.y + 0.15 + Math.sin(t * 2 + cl.angle) * 0.18,
                cl.center.z + Math.sin(a) * cl.radius
            );
        });

        renderer.render(scene, camera);

        // Project 3D node positions to 2D crisp HTML labels
        const w = stage.clientWidth, h = stage.clientHeight;
        trackedLabels.forEach(item => {
            projVec.copy(item.group.position);
            projVec.y += 0.68;
            projVec.project(camera);
            if (projVec.z > 1) {
                item.el.style.opacity = '0';
                return;
            }
            const x = (projVec.x * 0.5 + 0.5) * w;
            const y = (-projVec.y * 0.5 + 0.5) * h;
            item.el.style.left = x + 'px';
            item.el.style.top = y + 'px';
            item.el.style.opacity = '1';
        });
    }
    animate();
}

(function () {
    const btn = document.getElementById('topo-launch-btn');
    if (!btn) return;
    btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Loading 3D...';
        if (typeof THREE !== 'undefined') {
            initDwTopology3D();
            return;
        }
        const s = document.createElement('script');
        s.src = '/vendor/three/three.min.js';
        s.onload = initDwTopology3D;
        s.onerror = function () {
            btn.disabled = false;
            btn.textContent = 'Failed to load 3D — Retry';
        };
        document.body.appendChild(s);
    });
})();
</script>
@endpush
