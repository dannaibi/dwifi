@php
    $u = auth()->user();
    $show = fn (array $roles) => $u->hasRole('super_admin') || $u->hasRole($roles);
    $logo = \App\Support\Settings::logoUrl();
@endphp
<div class="p-3 border-bottom" style="border-color: var(--dw-border) !important;">
    @if ($logo)
        <div class="d-flex align-items-center justify-content-center p-2 rounded-3" style="background: rgba(255,255,255,.94); box-shadow: 0 6px 18px rgba(6,182,212,.22);">
            <img src="{{ $logo }}" alt="{{ \App\Support\Settings::get('brand_name', 'D.WIFI') }}" style="max-height: 46px; max-width: 100%; object-fit: contain; display: block;">
        </div>
    @else
        <div class="brand">
            <span class="brand-badge"><i class="bi bi-wifi"></i></span>
            <span>{{ \App\Support\Settings::get('brand_name', 'D.WIFI') }}</span>
        </div>
    @endif
    <div class="small mt-2 text-center" style="color: var(--dw-muted)">ISP Billing &amp; Hotspot OS</div>
</div>
<nav class="nav flex-column flex-grow-1 pb-3" style="overflow-y:auto;">
    <div class="nav-section">Overview</div>
    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <a class="nav-link {{ request()->routeIs('admin.alerts') ? 'active' : '' }}" href="{{ route('admin.alerts') }}">
        <i class="bi bi-bell"></i> Alerts Center
        @if (($alertCounts['total'] ?? 0) > 0)
            <span class="badge rounded-pill nav-badge {{ ($alertCounts['critical'] ?? 0) > 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $alertCounts['total'] }}</span>
        @endif
    </a>
    @if ($show(['accountant']))
        <a class="nav-link {{ request()->routeIs('admin.analytics') ? 'active' : '' }}" href="{{ route('admin.analytics') }}"><i class="bi bi-graph-up-arrow"></i> Analytics</a>
    @endif

    @if ($show(['network_admin']))
        <div class="nav-section">Network</div>
        <a class="nav-link {{ request()->routeIs('admin.network.routers*') ? 'active' : '' }}" href="{{ route('admin.network.routers') }}"><i class="bi bi-router"></i> Routers</a>
        <a class="nav-link {{ request()->routeIs('admin.network.access-points*') ? 'active' : '' }}" href="{{ route('admin.network.access-points') }}"><i class="bi bi-broadcast"></i> Access Points</a>
        <a class="nav-link {{ request()->routeIs('admin.network.sessions*') ? 'active' : '' }}" href="{{ route('admin.network.sessions') }}"><i class="bi bi-activity"></i> Active Sessions</a>
        <a class="nav-link {{ request()->routeIs('admin.network.commands*') ? 'active' : '' }}" href="{{ route('admin.network.commands') }}"><i class="bi bi-terminal"></i> Command Queue</a>
        <a class="nav-link {{ request()->routeIs('admin.network.reconcile*') ? 'active' : '' }}" href="{{ route('admin.network.reconcile') }}"><i class="bi bi-arrow-left-right"></i> Reconcile</a>
    @endif

    @if ($show(['cashier', 'accountant']))
        <div class="nav-section">Sales</div>
        @if ($show([]))
            <a class="nav-link {{ request()->routeIs('admin.packages*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}"><i class="bi bi-box-seam"></i> Packages</a>
        @endif
        <a class="nav-link {{ request()->routeIs('admin.vouchers.batches*') || request()->routeIs('admin.vouchers.batch.*') ? 'active' : '' }}" href="{{ route('admin.vouchers.batches') }}"><i class="bi bi-layers"></i> Voucher Batches</a>
        <a class="nav-link {{ request()->routeIs('admin.vouchers.index') ? 'active' : '' }}" href="{{ route('admin.vouchers.index') }}"><i class="bi bi-ticket-perforated"></i> Vouchers</a>
        <a class="nav-link {{ request()->routeIs('cashier.*') ? 'active' : '' }}" href="{{ route('cashier.pos') }}"><i class="bi bi-shop"></i> Cashier POS</a>
        @if ($show(['accountant']))
            <a class="nav-link {{ request()->routeIs('admin.resellers') ? 'active' : '' }}" href="{{ route('admin.resellers') }}"><i class="bi bi-people"></i> Resellers</a>
        @endif
    @endif

    @if ($show(['support_agent', 'cashier', 'accountant']))
        <div class="nav-section">Customers</div>
        <a class="nav-link {{ request()->routeIs('admin.customers*') ? 'active' : '' }}" href="{{ route('admin.customers') }}"><i class="bi bi-person-lines-fill"></i> Customer List</a>
    @endif

    @if ($show(['accountant', 'cashier']))
        <div class="nav-section">Finance</div>
        <a class="nav-link {{ request()->routeIs('admin.finance.payments') ? 'active' : '' }}" href="{{ route('admin.finance.payments') }}"><i class="bi bi-credit-card"></i> Payments</a>
        <a class="nav-link {{ request()->routeIs('admin.finance.bank-transfers') ? 'active' : '' }}" href="{{ route('admin.finance.bank-transfers') }}"><i class="bi bi-bank"></i> Bank Verification</a>
        @if ($show(['accountant']))
            <a class="nav-link {{ request()->routeIs('admin.finance.expenses') ? 'active' : '' }}" href="{{ route('admin.finance.expenses') }}"><i class="bi bi-receipt"></i> Expenses</a>
            <a class="nav-link {{ request()->routeIs('admin.finance.cash-registers') ? 'active' : '' }}" href="{{ route('admin.finance.cash-registers') }}"><i class="bi bi-cash-stack"></i> Cash Registers</a>
        @endif
    @endif

    <div class="nav-section">Reports &amp; System</div>
    @if ($show(['accountant']))
        <a class="nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i class="bi bi-bar-chart-line"></i> Reports</a>
    @endif
    @if ($show([]))
        <a class="nav-link {{ request()->routeIs('admin.audit-logs') ? 'active' : '' }}" href="{{ route('admin.audit-logs') }}"><i class="bi bi-shield-check"></i> Audit Logs</a>
        <a class="nav-link {{ request()->routeIs('admin.backups*') ? 'active' : '' }}" href="{{ route('admin.backups') }}"><i class="bi bi-database-check"></i> Backups</a>
        <a class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings') }}"><i class="bi bi-gear"></i> Settings &amp; Branding</a>
    @endif
    @if ($show(['network_admin']))
        <a class="nav-link {{ request()->routeIs('admin.sync') ? 'active' : '' }}" href="{{ route('admin.sync') }}"><i class="bi bi-cloud-arrow-up"></i> Sync Outbox</a>
    @endif
    @if ($show(['reseller']))
        <a class="nav-link {{ request()->routeIs('reseller.*') ? 'active' : '' }}" href="{{ route('reseller.dashboard') }}"><i class="bi bi-briefcase"></i> Reseller Portal</a>
    @endif
    <a class="nav-link" href="{{ route('portal.index') }}" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Captive Portal</a>
</nav>
