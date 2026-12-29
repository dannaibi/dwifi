@extends('layouts.admin')
@section('title', 'Reconcile Router Users')

@section('content')
@if ($error)
    <div class="alert alert-danger border-0"><i class="bi bi-x-octagon me-1"></i> Could not read users from the router: {{ $error }}</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card kpi-card p-3"><div class="small text-muted">Users on router</div><div class="fs-4 fw-bold">{{ $routerUserCount }}</div></div></div>
    <div class="col-md-3"><div class="card kpi-card p-3"><div class="small text-muted">Missing on router</div><div class="fs-4 fw-bold {{ $missing->count() ? 'text-danger' : 'text-success' }}">{{ $missing->count() }}</div></div></div>
    <div class="col-md-3"><div class="card kpi-card p-3"><div class="small text-muted">Orphans (no DB voucher)</div><div class="fs-4 fw-bold {{ $orphans->count() ? 'text-warning' : 'text-success' }}">{{ $orphans->count() }}</div></div></div>
    <div class="col-md-3"><div class="card kpi-card p-3"><div class="small text-muted">Expired but still enabled</div><div class="fs-4 fw-bold {{ $stale->count() ? 'text-warning' : 'text-success' }}">{{ $stale->count() }}</div></div></div>
</div>

<div class="card p-3 mb-3">
    <h2 class="h6 fw-bold mb-1"><i class="bi bi-arrow-left-right text-info me-1"></i> One-click fixes</h2>
    <p class="small text-muted mb-3">The billing database is the source of truth (manual §8.6). Each action is audited.</p>
    <div class="d-flex flex-wrap gap-2">
        @foreach ([
            ['push_missing', 'Push missing vouchers to router', 'primary', 'bi-cloud-upload', 'Create every missing voucher user on the MikroTik?'],
            ['disable_stale', 'Disable expired users & kick sessions', 'warning', 'bi-slash-circle', 'Disable all expired/voided users still enabled on the router?'],
            ['remove_orphans', 'Remove orphan DW- users', 'danger', 'bi-trash', 'Delete router users that have no matching voucher in the database?'],
        ] as [$action, $label, $color, $icon, $msg])
            <form method="POST" action="{{ route('admin.network.reconcile.fix') }}" data-confirm="{{ $msg }}">
                @csrf
                <input type="hidden" name="action" value="{{ $action }}">
                <button class="btn btn-sm btn-outline-{{ $color }}"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</button>
            </form>
        @endforeach
    </div>
</div>

<div class="row g-3">
    @foreach ([
        ['Missing on router', $missing->map(fn ($v) => [$v->username, $v->status . ' · ' . ($v->package?->name ?? '')])->values()],
        ['Orphans on router', $orphans->map(fn ($row, $name) => [$name, 'profile: ' . ($row['profile'] ?? '—')])->values()],
        ['Expired but enabled', $stale->map(fn ($v) => [$v->username, $v->status])->values()],
    ] as [$title, $rows])
        <div class="col-lg-4"><div class="card p-3 h-100">
            <h3 class="h6 fw-bold mb-2">{{ $title }}</h3>
            @forelse ($rows->take(15) as [$name, $sub])
                <div class="d-flex justify-content-between border-bottom py-1 small">
                    <span class="font-monospace">{{ $name }}</span><span class="text-muted">{{ $sub }}</span>
                </div>
            @empty
                <div class="text-success small"><i class="bi bi-check2-circle"></i> Nothing to fix</div>
            @endforelse
            @if ($rows->count() > 15)<div class="small text-muted mt-1">…and {{ $rows->count() - 15 }} more</div>@endif
        </div></div>
    @endforeach
</div>
@endsection
