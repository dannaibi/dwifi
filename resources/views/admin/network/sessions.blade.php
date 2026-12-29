@extends('layouts.admin')
@section('title', 'Active Hotspot Sessions')

@section('content')
<div class="card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-activity text-success me-1"></i> Live Hotspot Sessions</h2>
            <div class="small text-muted"><span class="pulse-dot me-1"></span>Auto-refreshes every 20s · synced from MikroTik every minute · <span id="dw-live-indicator"></span></div>
        </div>
        <form method="POST" action="{{ route('admin.network.sessions.sync') }}">
            @csrf
            <button class="btn btn-sm btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Sync Live from Router</button>
        </form>
    </div>

    <div id="sessions-live" data-live="20">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Username</th><th>Router</th><th>IP / MAC</th><th>Started</th><th>Data Used</th><th>State</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                @forelse ($sessions as $s)
                    <tr data-key="s{{ $s->id }}-{{ $s->session_state }}">
                        <td class="font-monospace small fw-semibold">{{ $s->username }}</td>
                        <td class="small">{{ $s->router?->name }}</td>
                        <td class="small font-monospace">{{ $s->ip_address }} / {{ $s->mac_address }}</td>
                        <td class="small text-muted">{{ \App\Support\LocalTime::format($s->started_at) }}</td>
                        <td class="small">{{ \App\Support\Money::formatBytes($s->bytes_in + $s->bytes_out) }}</td>
                        <td><span class="badge rounded-pill {{ $s->session_state === 'ACTIVE' ? 'bg-success' : 'bg-secondary' }}">{{ $s->session_state }}</span></td>
                        <td class="text-end">
                            @if ($s->session_state === 'ACTIVE')
                                <form method="POST" action="{{ route('admin.network.sessions.kick', $s) }}" class="d-inline" data-confirm="Disconnect {{ $s->username }} from the MikroTik now?">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-plug"></i> Kick</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No hotspot sessions recorded yet. Click "Sync Live from Router".</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $sessions->links() }}</div>
    </div>
</div>
@endsection
