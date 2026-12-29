@extends('layouts.admin')
@section('title', 'Access Points Inventory')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Ruijie &amp; WAVLINK Access Points</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Name</th><th>Vendor</th><th>Model</th><th>Mgmt IP</th><th>Mode</th><th>Location</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($accessPoints as $ap)
                        <tr>
                            <td class="fw-semibold">{{ $ap->name }}</td>
                            <td>{{ $ap->vendor }}</td>
                            <td class="small">{{ $ap->model }}</td>
                            <td class="font-monospace small">{{ $ap->management_ip ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $ap->mode }}</span></td>
                            <td class="small">{{ $ap->physical_location ?? '—' }}</td>
                            <td><span class="badge bg-info text-dark">{{ $ap->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Add Access Point</h2>
            <form method="POST" action="{{ route('admin.network.access-points.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Location</label>
                    <select name="location_id" class="form-select form-select-sm" required>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Router</label>
                    <select name="router_id" class="form-select form-select-sm">
                        @foreach ($routers as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">AP Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="AP-RUIJIE-02" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Vendor</label>
                    <select name="vendor" class="form-select form-select-sm" required>
                        <option value="Ruijie">Ruijie</option>
                        <option value="WAVLINK">WAVLINK</option>
                        <option value="MikroTik">MikroTik</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Exact Model / Revision</label>
                    <input type="text" name="model" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Management IP</label>
                    <input type="text" name="management_ip" class="form-control form-control-sm" placeholder="10.20.0.15">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Operating Mode</label>
                    <select name="mode" class="form-select form-select-sm" required>
                        <option value="AP_BRIDGE">AP / Bridge (Preferred)</option>
                        <option value="CONTROLLER">Controller Managed</option>
                        <option value="REPEATER">Repeater (Fallback)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Physical Mounting Location</label>
                    <input type="text" name="physical_location" class="form-control form-control-sm">
                </div>
                <button class="btn btn-primary btn-sm w-100">Save Access Point</button>
            </form>
        </div>
    </div>
</div>
@endsection
