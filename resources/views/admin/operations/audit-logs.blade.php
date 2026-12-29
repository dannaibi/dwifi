@extends('layouts.admin')
@section('title', 'Audit Logs')

@section('content')
<div class="card p-3">
    <h2 class="h6 fw-bold mb-3">Immutable Audit Trail (Secrets Redacted)</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Time (Lagos)</th><th>Actor</th><th>Action</th><th>Entity</th><th>IP</th></tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($log->created_at) }}</td>
                    <td class="small">{{ $log->actor?->name ?? 'System' }}</td>
                    <td class="font-monospace small fw-semibold">{{ $log->action }}</td>
                    <td class="small font-monospace">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                    <td class="small text-muted">{{ $log->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No audit events recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
