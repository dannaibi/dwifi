@extends('layouts.admin')
@section('title', 'Local / Cloud Sync Outbox')

@section('content')
<div class="card p-3 mb-3">
    <h2 class="h6 fw-bold mb-3">Registered Sync Nodes</h2>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Role</th><th>Node UUID</th><th>Last Sequence</th><th>Last Sync</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($nodes as $node)
                <tr>
                    <td class="fw-semibold">{{ $node->name }}</td>
                    <td><span class="badge bg-info text-dark">{{ $node->role }}</span></td>
                    <td class="font-monospace small">{{ $node->node_uuid }}</td>
                    <td>{{ $node->last_sequence_no }}</td>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($node->last_sync_at) }}</td>
                    <td><span class="badge bg-success">{{ $node->status }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card p-3">
    <h2 class="h6 fw-bold mb-3">Transactional Outbox Events</h2>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Seq</th><th>Event UUID</th><th>Type</th><th>Entity</th><th>Status</th><th>Attempts</th></tr></thead>
            <tbody>
            @forelse ($events as $ev)
                <tr>
                    <td>{{ $ev->sequence_no }}</td>
                    <td class="font-monospace small">{{ \Illuminate\Support\Str::limit($ev->event_uuid, 18) }}</td>
                    <td class="font-monospace small fw-semibold">{{ $ev->event_type }}</td>
                    <td class="small">{{ $ev->entity_type }} #{{ $ev->entity_id }}</td>
                    <td><span class="badge {{ $ev->status === 'ACKNOWLEDGED' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $ev->status }}</span></td>
                    <td class="small">{{ $ev->attempts }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No outbox events queued yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $events->links() }}</div>
</div>
@endsection
