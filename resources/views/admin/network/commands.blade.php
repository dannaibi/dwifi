@extends('layouts.admin')
@section('title', 'Router Command Queue')

@section('content')
<div class="card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-terminal text-info me-1"></i> Retryable Router Commands</h2>
        <form method="POST" action="{{ route('admin.network.commands.retry-all') }}" data-confirm="Retry every queued, waiting and failed command now?">
            @csrf
            <button class="btn btn-sm btn-primary"><i class="bi bi-arrow-clockwise me-1"></i>Retry All Failed / Queued</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Queued At</th><th>Router</th><th>Type</th><th>Status</th><th>Attempts</th><th>Last Error</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
            @forelse ($commands as $cmd)
                <tr>
                    <td class="small text-muted">{{ \App\Support\LocalTime::format($cmd->queued_at) }}</td>
                    <td class="small">{{ $cmd->router?->name }}</td>
                    <td class="font-monospace small">{{ $cmd->command_type }}</td>
                    <td><span class="badge {{ $cmd->status === 'SUCCEEDED' ? 'bg-success' : ($cmd->status === 'FAILED' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $cmd->status }}</span></td>
                    <td class="small">{{ $cmd->attempts }}</td>
                    <td class="small text-danger">{{ $cmd->last_error ?? '—' }}</td>
                    <td class="text-end">
                        @if (in_array($cmd->status, ['QUEUED', 'RETRY_WAIT']))
                            <form method="POST" action="{{ route('admin.network.commands.run', $cmd) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary">Execute Now</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-3">Command queue is empty.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $commands->links() }}</div>
</div>
@endsection
