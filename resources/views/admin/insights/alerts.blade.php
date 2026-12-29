@extends('layouts.admin')
@section('title', 'Alerts Center')

@section('content')
@php
    $styles = [
        'critical' => ['bg-danger', 'Critical'],
        'warning' => ['bg-warning text-dark', 'Warning'],
        'info' => ['bg-info text-dark', 'Info'],
    ];
@endphp
<div class="card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-bell text-warning me-1"></i> Operational Alerts</h2>
        <span class="small text-muted">{{ count($alerts) }} open · evaluated live</span>
    </div>

    @forelse ($alerts as $a)
        <a href="{{ $a['url'] ?? '#' }}" class="d-flex align-items-start gap-3 p-3 mb-2 rounded-3 text-decoration-none"
           style="border: 1px solid var(--dw-border); color: var(--dw-text); background: var(--dw-input);">
            <span class="badge {{ $styles[$a['severity']][0] }} rounded-pill mt-1">{{ $styles[$a['severity']][1] }}</span>
            <div class="flex-grow-1">
                <div class="fw-semibold"><i class="bi bi-{{ $a['icon'] }} me-1"></i>{{ $a['title'] }}</div>
                <div class="small text-muted">{{ $a['detail'] }}</div>
            </div>
            <i class="bi bi-chevron-right text-muted align-self-center"></i>
        </a>
    @empty
        <div class="text-center py-5">
            <div class="fs-1 text-success"><i class="bi bi-check2-circle"></i></div>
            <div class="fw-semibold">All systems healthy</div>
            <div class="small text-muted">No router, payment, sync or stock issues detected.</div>
        </div>
    @endforelse
</div>
@endsection
