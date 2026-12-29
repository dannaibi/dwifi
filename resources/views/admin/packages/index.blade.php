@extends('layouts.admin')
@section('title', 'Packages')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Hotspot Packages</h2>
                <form method="POST" action="{{ route('admin.packages.sync-profiles') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i>Sync Profiles to Router</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Code</th><th>Name</th><th>Price</th><th>Validity</th><th>Speed</th><th>Stock</th><th>Status</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($packages as $pkg)
                        <tr>
                            <td class="font-monospace small">{{ $pkg->code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $pkg->name }}</div>
                                <div class="small text-muted">{{ $pkg->device_limit }} dev • {{ $pkg->formattedQuota() }}</div>
                            </td>
                            <td class="fw-bold">{{ $pkg->formattedPrice() }}</td>
                            <td class="small">{{ $pkg->formattedValidity() }}</td>
                            <td class="small">{{ $pkg->formattedSpeed() }}</td>
                            <td class="small">{{ $pkg->available_vouchers_count }}</td>
                            <td><span class="badge {{ $pkg->status === 'ACTIVE' ? 'bg-success' : 'bg-secondary' }}">{{ $pkg->status }}</span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-info me-1"
                                    onclick="openEditPkg(this)"
                                    data-url="{{ route('admin.packages.update', $pkg) }}"
                                    data-name="{{ $pkg->name }}"
                                    data-price="{{ \App\Support\Money::koboToNairaString((int) $pkg->price_kobo) }}"
                                    data-val="{{ $pkg->validity_value }}"
                                    data-type="{{ $pkg->validity_type }}"
                                    data-dev="{{ $pkg->device_limit }}"
                                    data-down="{{ $pkg->profile?->download_kbps ?? 5000 }}"
                                    data-up="{{ $pkg->profile?->upload_kbps ?? 2000 }}"
                                    data-profile="{{ $pkg->profile?->router_profile_name ?? 'default' }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.packages.toggle', $pkg) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary">{{ $pkg->status === 'ACTIVE' ? 'Archive' : 'Activate' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.packages.destroy', $pkg) }}" class="d-inline ms-1" data-confirm="Permanently delete package '{{ $pkg->name }}'? Unused vouchers in this package will also be removed.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete package"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-3">
            <h2 class="h6 fw-bold mb-3">Create Package</h2>
            <form method="POST" action="{{ route('admin.packages.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small">Location</label>
                    <select name="location_id" class="form-select form-select-sm" required>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label small">Code</label>
                        <input type="text" name="code" class="form-control form-control-sm" placeholder="2HR-STD" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label small">Name</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="2 Hours Standard" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Price (₦ NGN)</label>
                        <input type="number" step="0.01" name="price_naira" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Devices</label>
                        <input type="number" name="device_limit" value="1" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label small">Duration</label>
                        <input type="number" name="validity_value" value="1" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label small">Unit</label>
                        <select name="validity_type" class="form-select form-select-sm">
                            <option value="MINUTES">Minutes</option>
                            <option value="HOURS" selected>Hours</option>
                            <option value="DAYS">Days</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Validity Starts</label>
                    <select name="validity_start_mode" class="form-select form-select-sm">
                        <option value="FIRST_LOGIN">First Successful Login</option>
                        <option value="PURCHASE">At Purchase</option>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Download (kbps)</label>
                        <input type="number" name="download_kbps" value="5000" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Upload (kbps)</label>
                        <input type="number" name="upload_kbps" value="2000" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">RouterOS Profile Name</label>
                    <input type="text" name="router_profile_name" value="dwifi-5m" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Data Cap (MB, optional)</label>
                    <input type="number" name="data_limit_mb" class="form-control form-control-sm" placeholder="Leave blank for unlimited">
                </div>
                <button class="btn btn-primary btn-sm w-100">Create Package</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('modals')
{{-- Edit Package Modal (rendered at body root so it never sits behind the Bootstrap backdrop) --}}
<div class="modal fade" id="editPkgModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" id="editPkgForm">
            @csrf @method('PUT')
            <div class="modal-header border-bottom"><h5 class="modal-title h6 fw-bold">Edit Package</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small">Name</label><input type="text" name="name" id="ep-name" class="form-control form-control-sm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Price (₦)</label><input type="number" step="0.01" name="price_naira" id="ep-price" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small">Devices</label><input type="number" name="device_limit" id="ep-dev" class="form-control form-control-sm" required></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-5"><label class="form-label small">Duration</label><input type="number" name="validity_value" id="ep-val" class="form-control form-control-sm" required></div>
                    <div class="col-7"><label class="form-label small">Unit</label>
                        <select name="validity_type" id="ep-type" class="form-select form-select-sm">
                            <option value="MINUTES">Minutes</option><option value="HOURS">Hours</option><option value="DAYS">Days</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Download (kbps)</label><input type="number" name="download_kbps" id="ep-down" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small">Upload (kbps)</label><input type="number" name="upload_kbps" id="ep-up" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-2"><label class="form-label small">RouterOS Profile Name</label><input type="text" name="router_profile_name" id="ep-profile" class="form-control form-control-sm" required></div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Save Changes</button>
            </div>
        </form>
    </div></div>
</div>
@endpush

@push('scripts')
<script>
window.openEditPkg = function (btn) {
    document.getElementById('editPkgForm').action = btn.dataset.url;
    document.getElementById('ep-name').value = btn.dataset.name;
    document.getElementById('ep-price').value = btn.dataset.price;
    document.getElementById('ep-val').value = btn.dataset.val;
    document.getElementById('ep-type').value = btn.dataset.type;
    document.getElementById('ep-dev').value = btn.dataset.dev;
    document.getElementById('ep-down').value = btn.dataset.down;
    document.getElementById('ep-up').value = btn.dataset.up;
    document.getElementById('ep-profile').value = btn.dataset.profile;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('editPkgModal')).show();
};
</script>
@endpush
