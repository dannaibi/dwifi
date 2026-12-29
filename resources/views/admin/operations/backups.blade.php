@extends('layouts.admin')
@section('title', 'Database Backups')

@section('content')
<div class="card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-database-check text-primary me-1"></i> Database Snapshots</h2>
            <div class="small text-muted">Create and download checksum-verified JSON snapshots for offsite retention.</div>
        </div>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('admin.backups.router-export') }}">
                @csrf
                <button class="btn btn-sm btn-outline-info fw-semibold"><i class="bi bi-router me-1"></i>Backup Router Config</button>
            </form>
            <form method="POST" action="{{ route('admin.backups.create') }}">
                @csrf
                <button class="btn btn-sm btn-primary fw-semibold"><i class="bi bi-plus-circle me-1"></i>Create DB Snapshot</button>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>ID</th><th>Type</th><th>Path</th><th>Size</th><th>SHA-256 Checksum</th><th>Status</th><th>Created</th><th class="text-end">Download</th></tr>
            </thead>
            <tbody>
            @forelse ($backups as $b)
                <tr>
                    <td class="small">#{{ $b->id }}</td>
                    <td class="small font-monospace">{{ $b->backup_type }}</td>
                    <td class="small font-monospace">{{ $b->path }}</td>
                    <td class="small">{{ \App\Support\Money::formatBytes((int) $b->size_bytes) }}</td>
                    <td class="small font-monospace text-muted">{{ \Illuminate\Support\Str::limit($b->checksum, 14) }}</td>
                    <td><span class="badge bg-success">{{ $b->status }}</span></td>
                    <td class="small text-muted">{{ $b->completed_at }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.backups.download', $b->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No backups created yet. Click "Create Backup Now".</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
