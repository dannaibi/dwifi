<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>@yield('title', 'Dashboard') — {{ \App\Support\Settings::get('brand_name', 'D.WIFI') }}</title>
    <script>
        // Apply saved theme before paint to avoid a flash
        (function () {
            var t = localStorage.getItem('dw-theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root, [data-bs-theme="dark"] {
            --dw-bg: #060b18;
            --dw-glass: rgba(15, 23, 42, 0.72);
            --dw-glass-solid: #0f172a;
            --dw-border: rgba(148, 163, 184, 0.2);
            --dw-text: #f1f5f9;
            --dw-muted: #94a3b8;
            --dw-input: rgba(2, 6, 23, 0.58);
            --dw-sidebar: rgba(6, 11, 24, 0.86);
            --dw-hover: rgba(34, 211, 238, 0.09);
            --dw-shadow: 0 12px 34px rgba(0, 0, 0, 0.3);
            --dw-orb-opacity: .30;
            --dw-accent: #06b6d4;
            --dw-accent-2: #2563eb;
        }
        [data-bs-theme="light"] {
            --dw-bg: #eef2f7;
            --dw-glass: rgba(255, 255, 255, 0.86);
            --dw-glass-solid: #ffffff;
            --dw-border: rgba(100, 116, 139, 0.22);
            --dw-text: #0f172a;
            --dw-muted: #64748b;
            --dw-input: #ffffff;
            --dw-sidebar: rgba(255, 255, 255, 0.92);
            --dw-hover: rgba(6, 182, 212, 0.1);
            --dw-shadow: 0 8px 26px rgba(15, 23, 42, 0.08);
            --dw-orb-opacity: .16;
        }
        html, body { background: var(--dw-bg); color: var(--dw-text); min-height: 100vh; overflow-x: hidden; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; transition: background .25s ease, color .25s ease; }

        .dw-orbs { position: fixed; inset: 0; overflow: hidden; z-index: 0; pointer-events: none; background:
            radial-gradient(600px circle at 8% 6%, rgba(6,182,212,var(--dw-orb-opacity)), transparent 65%),
            radial-gradient(560px circle at 92% 94%, rgba(59,130,246,var(--dw-orb-opacity)), transparent 65%),
            radial-gradient(420px circle at 52% 45%, rgba(139,92,246,calc(var(--dw-orb-opacity) * .55)), transparent 70%); }
        .dw-orb { display: none; }
        .dw-shell { position: relative; }

        /* Sidebar */
        .sidebar { width: 258px; min-height: 100vh; background: var(--dw-sidebar); border-right: 1px solid var(--dw-border); color: var(--dw-text); }
        .sidebar .brand { font-size: 1.25rem; font-weight: 800; letter-spacing: .05em; display: flex; align-items: center; gap: .6rem; color: var(--dw-text); }
        .brand-badge { width: 36px; height: 36px; border-radius: .7rem; background: linear-gradient(135deg, var(--dw-accent), var(--dw-accent-2)); display: inline-flex; align-items: center; justify-content: center; color: #fff; box-shadow: 0 6px 18px rgba(6,182,212,.38); overflow: hidden; }
        .brand-badge img { width: 100%; height: 100%; object-fit: cover; }
        .sidebar .nav-section { font-size: .66rem; text-transform: uppercase; letter-spacing: .11em; color: var(--dw-muted); padding: 1rem 1rem .3rem; font-weight: 700; }
        .sidebar a.nav-link { color: var(--dw-text); opacity: .86; border-radius: .65rem; margin: 2px .6rem; padding: .5rem .8rem; font-size: .87rem; font-weight: 500; display: flex; align-items: center; gap: .65rem; transition: all .18s ease; }
        .sidebar a.nav-link:hover { background: var(--dw-hover); opacity: 1; transform: translateX(3px); }
        .sidebar a.nav-link.active { background: linear-gradient(90deg, rgba(6,182,212,.26), rgba(37,99,235,.14)); opacity: 1; border-left: 3px solid var(--dw-accent); font-weight: 600; }
        .nav-badge { margin-left: auto; font-size: .65rem; }

        /* Topbar */
        .topbar { background: var(--dw-sidebar); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border-bottom: 1px solid var(--dw-border); position: sticky; top: 0; z-index: 20; }
        .icon-btn { position: relative; width: 38px; height: 38px; border-radius: .65rem; border: 1px solid var(--dw-border); background: var(--dw-glass); color: var(--dw-text); display: inline-flex; align-items: center; justify-content: center; transition: all .15s ease; text-decoration: none; }
        .icon-btn:hover { border-color: var(--dw-accent); color: var(--dw-accent); transform: translateY(-1px); }
        .icon-btn .dot { position: absolute; top: -5px; right: -5px; min-width: 18px; height: 18px; border-radius: 99px; font-size: .62rem; font-weight: 700; display: flex; align-items: center; justify-content: center; padding: 0 4px; color: #fff; }
        .search-trigger { display: flex; align-items: center; gap: .6rem; padding: .4rem .8rem; border-radius: .65rem; border: 1px solid var(--dw-border); background: var(--dw-glass); color: var(--dw-muted); font-size: .85rem; min-width: 230px; cursor: pointer; transition: border-color .15s; }
        .search-trigger:hover { border-color: var(--dw-accent); }
        kbd.dw-kbd { background: var(--dw-hover); border: 1px solid var(--dw-border); color: var(--dw-muted); border-radius: .35rem; padding: 0 .4rem; font-size: .7rem; margin-left: auto; }

        /* Glass cards & inputs (theme-aware) */
        .card { background: var(--dw-glass) !important; border: 1px solid var(--dw-border) !important; border-radius: 1rem; box-shadow: var(--dw-shadow); color: var(--dw-text); transition: box-shadow .2s ease, transform .2s ease, border-color .2s ease; }
        .kpi-card:hover { transform: translateY(-3px); border-color: rgba(34,211,238,.5) !important; box-shadow: 0 16px 38px rgba(6,182,212,.16); }
        .kpi-icon { width: 44px; height: 44px; border-radius: .85rem; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem; }
        .card .bg-white, .card .bg-light { background: var(--dw-input) !important; border-color: var(--dw-border) !important; color: var(--dw-text) !important; }
        .table { --bs-table-bg: transparent; --bs-table-hover-bg: var(--dw-hover); --bs-table-color: var(--dw-text); --bs-table-border-color: var(--dw-border); }
        .table thead.table-light th { background: var(--dw-input) !important; color: var(--dw-muted) !important; border-bottom: 1px solid var(--dw-border); font-size: .74rem; text-transform: uppercase; letter-spacing: .06em; }
        .form-control, .form-select { background: var(--dw-input) !important; border: 1px solid var(--dw-border) !important; color: var(--dw-text) !important; }
        .form-control:focus, .form-select:focus { border-color: #22d3ee !important; box-shadow: 0 0 0 3px rgba(34,211,238,.18) !important; }
        .text-muted { color: var(--dw-muted) !important; }
        .text-dark, .text-white { color: var(--dw-text) !important; }
        .border-bottom, .border-top { border-color: var(--dw-border) !important; }
        .btn-primary { background: linear-gradient(90deg, #06b6d4, #2563eb); border: 0; box-shadow: 0 6px 18px rgba(6,182,212,.28); }
        .btn-primary:hover { filter: brightness(1.08); }
        .btn { border-radius: .6rem; font-weight: 500; transition: transform .12s ease, filter .15s ease; }
        .btn:active { transform: scale(.98); }
        .dropdown-menu, .modal-content, .offcanvas { background: var(--dw-glass-solid); color: var(--dw-text); border: 1px solid var(--dw-border); }

        .pulse-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; display: inline-block; box-shadow: 0 0 0 0 rgba(34,197,94,.7); animation: dwPulse 2s infinite; }
        @keyframes dwPulse { 0% { box-shadow: 0 0 0 0 rgba(34,197,94,.65); } 70% { box-shadow: 0 0 0 8px rgba(34,197,94,0); } 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); } }
        @keyframes dwFadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes dwRowFlash { 0% { background: rgba(34,211,238,.28); } 100% { background: transparent; } }
        main.dw-main { animation: dwFadeIn .3s ease; }
        .dw-row-new { animation: dwRowFlash 2.2s ease-out; }

        /* Skeleton loader */
        .dw-skeleton { position: relative; overflow: hidden; background: var(--dw-hover); border-radius: .5rem; min-height: 1rem; }
        .dw-skeleton::after { content: ""; position: absolute; inset: 0; transform: translateX(-100%); background: linear-gradient(90deg, transparent, rgba(148,163,184,.25), transparent); animation: dwShimmer 1.3s infinite; }
        @keyframes dwShimmer { 100% { transform: translateX(100%); } }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(148,163,184,.35); border-radius: 99px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(34,211,238,.6); }

        /* Toasts */
        #dw-toasts { position: fixed; top: 76px; right: 18px; z-index: 2000; display: flex; flex-direction: column; gap: 10px; width: min(380px, calc(100vw - 36px)); }
        .dw-toast { display: flex; gap: .7rem; align-items: flex-start; background: var(--dw-glass-solid); color: var(--dw-text); border: 1px solid var(--dw-border); border-left: 4px solid var(--dw-accent); border-radius: .8rem; padding: .75rem .9rem; box-shadow: 0 14px 36px rgba(0,0,0,.32); font-size: .88rem; animation: dwToastIn .3s ease; }
        .dw-toast.success { border-left-color: #22c55e; } .dw-toast.warning { border-left-color: #f59e0b; } .dw-toast.error { border-left-color: #ef4444; }
        .dw-toast.leaving { opacity: 0; transform: translateX(30px); transition: all .25s ease; }
        @keyframes dwToastIn { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }

        /* Command palette */
        #dw-palette .modal-dialog { margin-top: 12vh; max-width: 620px; }
        #dw-palette .modal-content { border-radius: 1rem; overflow: hidden; }
        #dw-palette-input { background: transparent !important; border: 0 !important; box-shadow: none !important; font-size: 1.05rem; padding: 1rem 1.1rem; }
        .pal-group { font-size: .66rem; text-transform: uppercase; letter-spacing: .1em; color: var(--dw-muted); padding: .6rem 1.1rem .2rem; font-weight: 700; }
        .pal-item { display: flex; align-items: center; gap: .75rem; padding: .55rem 1.1rem; color: var(--dw-text); text-decoration: none; font-size: .9rem; cursor: pointer; }
        .pal-item .sub { margin-left: auto; font-size: .75rem; color: var(--dw-muted); }
        .pal-item.active, .pal-item:hover { background: linear-gradient(90deg, rgba(6,182,212,.22), rgba(37,99,235,.1)); color: var(--dw-text); }
    </style>
    @stack('styles')
</head>
<body>
<div class="dw-orbs" aria-hidden="true"><div class="dw-orb dw-orb-1"></div><div class="dw-orb dw-orb-2"></div><div class="dw-orb dw-orb-3"></div></div>

<div class="d-flex dw-shell">
    <aside class="sidebar d-none d-lg-flex flex-column shrink-0">
        @include('layouts.partials.sidebar-nav')
    </aside>

    <div class="offcanvas offcanvas-start sidebar d-lg-none" tabindex="-1" id="mobileSidebar">
        <div class="offcanvas-body p-0 d-flex flex-column">
            @include('layouts.partials.sidebar-nav')
        </div>
    </div>

    <div class="flex-grow-1 min-vh-100 d-flex flex-column" style="min-width: 0;">
        <header class="topbar px-3 px-md-4 py-2 d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
                <h1 class="h5 mb-0 fw-bold">@yield('title', 'Dashboard')</h1>
            </div>

            <div class="d-none d-md-block">
                <div class="search-trigger" id="dw-search-open" role="button" tabindex="0">
                    <i class="bi bi-search"></i><span>Search or jump to…</span><kbd class="dw-kbd">Ctrl K</kbd>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button class="icon-btn d-md-none" id="dw-search-open-m" type="button" aria-label="Search"><i class="bi bi-search"></i></button>
                <span class="badge rounded-pill bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-3 py-2 d-none d-xl-inline-flex align-items-center gap-2">
                    <span class="pulse-dot"></span><span>{{ strtoupper(config('dwifi.node_mode', 'local')) }} · {{ strtoupper(config('dwifi.router_driver', 'mock')) }}</span>
                </span>
                <a href="{{ route('admin.alerts') }}" class="icon-btn" aria-label="Alerts" title="Alerts">
                    <i class="bi bi-bell"></i>
                    @if (($alertCounts['total'] ?? 0) > 0)
                        <span class="dot {{ ($alertCounts['critical'] ?? 0) > 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $alertCounts['total'] }}</span>
                    @endif
                </a>
                <button class="icon-btn" id="dw-theme-toggle" type="button" aria-label="Toggle theme" title="Toggle light / dark"><i class="bi bi-moon-stars" id="dw-theme-icon"></i></button>
                <span class="small d-none d-lg-inline fw-medium" style="color: var(--dw-muted)">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline">Logout</span></button>
                </form>
            </div>
        </header>

        <main class="dw-main p-3 p-md-4 flex-grow-1">
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow" role="alert">
                    <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<div id="dw-toasts" aria-live="polite"></div>

{{-- Command palette --}}
<div class="modal fade" id="dw-palette" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content shadow-lg">
        <div class="d-flex align-items-center border-bottom" style="border-color: var(--dw-border) !important;">
            <i class="bi bi-search ms-3" style="color: var(--dw-muted)"></i>
            <input id="dw-palette-input" type="text" class="form-control" placeholder="Type a page name, voucher code, customer or order no…" autocomplete="off">
            <kbd class="dw-kbd me-3">Esc</kbd>
        </div>
        <div id="dw-palette-results" style="max-height: 55vh; overflow-y: auto; padding-bottom: .5rem;"></div>
    </div></div>
</div>

{{-- Confirm modal (replaces browser confirm()) --}}
<div class="modal fade" id="dw-confirm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
        <div class="modal-body text-center p-4">
            <div class="mb-2" style="font-size:2rem; color:#f59e0b;"><i class="bi bi-exclamation-triangle"></i></div>
            <div id="dw-confirm-msg" class="mb-3 fw-semibold">Are you sure?</div>
            <div class="d-flex gap-2 justify-content-center">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="dw-confirm-ok">Yes, continue</button>
            </div>
        </div>
    </div></div>
</div>

@stack('modals')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.DW = {
    routes: {
        search: @json(route('admin.api.search')),
        pages: @json(app(\App\Support\NavIndex::class)->forUser(auth()->user())),
    },
    flash: @json(array_filter(['success' => session('success'), 'warning' => session('warning')])),
};

/* ---------- Toasts ---------- */
window.dwToast = function (msg, type) {
    type = type || 'info';
    var icons = { success: 'check-circle-fill text-success', warning: 'exclamation-triangle-fill text-warning', error: 'x-octagon-fill text-danger', info: 'info-circle-fill text-info' };
    var el = document.createElement('div');
    el.className = 'dw-toast ' + type;
    el.innerHTML = '<i class="bi bi-' + (icons[type] || icons.info) + ' fs-5"></i><div class="flex-grow-1"></div><button type="button" class="btn-close btn-sm"></button>';
    el.children[1].textContent = msg;
    var close = function () { el.classList.add('leaving'); setTimeout(function () { el.remove(); }, 260); };
    el.querySelector('.btn-close').addEventListener('click', close);
    document.getElementById('dw-toasts').appendChild(el);
    setTimeout(close, 5200);
};
window.dwCopy = function (text, label) {
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(text).then(function () { dwToast((label || 'Copied') + ': ' + text, 'success'); });
};
Object.keys(DW.flash).forEach(function (k) { dwToast(DW.flash[k], k); });

/* ---------- Theme toggle ---------- */
(function () {
    var icon = document.getElementById('dw-theme-icon');
    function paint() { icon.className = 'bi ' + (document.documentElement.getAttribute('data-bs-theme') === 'light' ? 'bi-sun' : 'bi-moon-stars'); }
    paint();
    document.getElementById('dw-theme-toggle').addEventListener('click', function () {
        var next = document.documentElement.getAttribute('data-bs-theme') === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', next);
        localStorage.setItem('dw-theme', next);
        paint();
        document.dispatchEvent(new CustomEvent('dw:theme', { detail: next }));
    });
})();

/* ---------- Confirm modal: any form with data-confirm="message" ---------- */
(function () {
    var modalEl = document.getElementById('dw-confirm');
    var modal = new bootstrap.Modal(modalEl);
    var pending = null;
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') return;
        e.preventDefault();
        pending = form;
        document.getElementById('dw-confirm-msg').textContent = form.dataset.confirm;
        modal.show();
    }, true);
    document.getElementById('dw-confirm-ok').addEventListener('click', function () {
        if (!pending) return;
        pending.dataset.confirmed = '1';
        var f = pending; pending = null; modal.hide();
        f.requestSubmit ? f.requestSubmit() : f.submit();
    });
})();

/* ---------- Command palette (Ctrl/Cmd + K) ---------- */
(function () {
    var modalEl = document.getElementById('dw-palette');
    var modal = new bootstrap.Modal(modalEl);
    var input = document.getElementById('dw-palette-input');
    var box = document.getElementById('dw-palette-results');
    var items = [], idx = 0, timer = null, remote = [];

    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function render() {
        var q = input.value.trim().toLowerCase();
        var pages = DW.routes.pages.filter(function (p) { return !q || p.title.toLowerCase().indexOf(q) > -1 || p.group.toLowerCase().indexOf(q) > -1; }).slice(0, 9)
            .map(function (p) { return { group: 'Pages', icon: p.icon, title: p.title, sub: p.group, url: p.url }; });
        items = pages.concat(remote);
        var html = '', last = '';
        items.forEach(function (it, i) {
            if (it.group !== last) { html += '<div class="pal-group">' + esc(it.group) + '</div>'; last = it.group; }
            html += '<a class="pal-item' + (i === idx ? ' active' : '') + '" href="' + esc(it.url) + '" data-i="' + i + '"><i class="bi bi-' + esc(it.icon) + '"></i><span>' + esc(it.title) + '</span><span class="sub">' + esc(it.sub || '') + '</span></a>';
        });
        box.innerHTML = html || '<div class="p-4 text-center" style="color:var(--dw-muted)">No results</div>';
        var act = box.querySelector('.active'); if (act) act.scrollIntoView({ block: 'nearest' });
    }
    function open() { modal.show(); }
    modalEl.addEventListener('shown.bs.modal', function () { input.focus(); input.select(); });
    modalEl.addEventListener('show.bs.modal', function () { idx = 0; remote = []; input.value = ''; render(); });
    ['dw-search-open', 'dw-search-open-m'].forEach(function (id) { var el = document.getElementById(id); if (el) el.addEventListener('click', open); });
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); open(); }
    });
    input.addEventListener('input', function () {
        idx = 0; render(); clearTimeout(timer);
        var q = input.value.trim();
        if (q.length < 2) { remote = []; render(); return; }
        timer = setTimeout(function () {
            fetch(DW.routes.search + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); }).then(function (d) { remote = d.results || []; render(); }).catch(function () {});
        }, 200);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); idx = Math.min(items.length - 1, idx + 1); render(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); idx = Math.max(0, idx - 1); render(); }
        else if (e.key === 'Enter' && items[idx]) { window.location.href = items[idx].url; }
    });
})();

/* ---------- Live auto-refresh regions: <div id="x" data-live="10"> ---------- */
(function () {
    document.querySelectorAll('[data-live]').forEach(function (el) {
        var secs = Math.max(3, parseInt(el.dataset.live, 10) || 10);
        var busy = false;
        function snapshot(node) { return Array.from(node.querySelectorAll('tbody tr')).map(function (tr) { return tr.dataset.key || tr.textContent.trim().slice(0, 60); }); }
        setInterval(function () {
            if (document.hidden || busy || el.matches(':focus-within')) return;
            busy = true;
            fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var fresh = doc.getElementById(el.id);
                    if (!fresh) return;
                    var before = snapshot(el);
                    el.innerHTML = fresh.innerHTML;
                    el.querySelectorAll('tbody tr').forEach(function (tr) {
                        var key = tr.dataset.key || tr.textContent.trim().slice(0, 60);
                        if (before.indexOf(key) === -1) tr.classList.add('dw-row-new');
                    });
                    var ind = document.getElementById('dw-live-indicator'); if (ind) ind.textContent = 'Updated ' + new Date().toLocaleTimeString();
                }).catch(function () {}).finally(function () { busy = false; });
        }, secs * 1000);
    });
})();

/* ---------- Animated number counters: <span data-count="1234" data-prefix="₦"> ---------- */
(function () {
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var target = parseFloat(el.dataset.count) || 0, dec = parseInt(el.dataset.decimals || '0', 10);
        var prefix = el.dataset.prefix || '', start = null, dur = 900;
        function fmt(v) { return prefix + v.toLocaleString(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec }); }
        function step(ts) {
            if (start === null) start = ts;
            var p = Math.min(1, (ts - start) / dur), eased = 1 - Math.pow(1 - p, 3);
            el.textContent = fmt(target * eased);
            if (p < 1) requestAnimationFrame(step);
        }
        el.textContent = fmt(0); requestAnimationFrame(step);
    });
})();
</script>
@stack('scripts')
</body>
</html>
