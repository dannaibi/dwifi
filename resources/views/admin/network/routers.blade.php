@extends('layouts.admin')
@section('title', 'Routers')

@section('content')
<div class="card p-3 mb-3">
    <h2 class="h6 fw-bold mb-3">Managed MikroTik Routers</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Identity</th>
                    <th>Model / Version</th>
                    <th>Management Host</th>
                    <th>API Port</th>
                    <th>Status</th>
                    <th>Last Seen</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($routers as $router)
                <tr>
                    <td class="fw-semibold">{{ $router->name }}</td>
                    <td class="font-monospace small">{{ $router->identity ?? '—' }}</td>
                    <td class="small">{{ $router->model }} / {{ $router->routeros_version }}</td>
                    <td class="font-monospace small">{{ $router->management_host }}</td>
                    <td class="small">{{ $router->use_tls ? $router->api_tls_port . ' (TLS)' : $router->api_port }}</td>
                    <td><span class="badge {{ $router->status === 'ONLINE' ? 'bg-success' : ($router->status === 'LAB' ? 'bg-info text-dark' : 'bg-secondary') }}">{{ $router->status }}</span></td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($router->last_seen_at) }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.network.routers.test', $router) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-outline-primary">Test Connection</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card p-3">
    <h2 class="h6 fw-bold mb-3">Recent Router Events</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Time</th><th>Router</th><th>Type</th><th>Severity</th><th>Message</th></tr>
            </thead>
            <tbody>
            @forelse ($events as $ev)
                <tr>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($ev->occurred_at) }}</td>
                    <td class="small">{{ $ev->router?->name }}</td>
                    <td class="font-monospace small">{{ $ev->event_type }}</td>
                    <td><span class="badge {{ $ev->severity === 'ERROR' ? 'bg-danger' : 'bg-secondary' }}">{{ $ev->severity }}</span></td>
                    <td class="small">{{ $ev->message }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No router events yet. Click "Test Connection" above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
