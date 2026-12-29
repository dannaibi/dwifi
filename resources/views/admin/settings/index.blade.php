@extends('layouts.admin')
@section('title', 'Settings & Branding')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
    @csrf
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card p-4 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-palette text-info me-1"></i> Branding &amp; Captive Portal</h2>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Brand name</label>
                        <input type="text" name="brand_name" value="{{ old('brand_name', $settings['brand_name']) }}" class="form-control" maxlength="40" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tagline (shown on portal header)</label>
                        <input type="text" name="brand_tagline" value="{{ old('brand_tagline', $settings['brand_tagline']) }}" class="form-control" maxlength="80">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Support phone</label>
                        <input type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}" class="form-control" maxlength="40" placeholder="08179371592">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">WhatsApp number</label>
                        <input type="text" name="whatsapp_phone" value="{{ old('whatsapp_phone', $settings['whatsapp_phone'] ?? $settings['support_phone']) }}" class="form-control" maxlength="40" placeholder="08179371592">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Low stock threshold</label>
                        <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" class="form-control" min="0" max="1000" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Portal welcome message</label>
                        <input type="text" name="portal_welcome" value="{{ old('portal_welcome', $settings['portal_welcome']) }}" class="form-control" maxlength="200" placeholder="e.g. Free Wi-Fi tip: buy a daily plan and save 20%">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Portal banner / announcement (leave empty to hide)</label>
                        <input type="text" name="portal_banner" value="{{ old('portal_banner', $settings['portal_banner']) }}" class="form-control" maxlength="200" placeholder="e.g. Weekend promo: 7-day plan now ₦3,000!">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Receipt footer</label>
                        <input type="text" name="receipt_footer" value="{{ old('receipt_footer', $settings['receipt_footer']) }}" class="form-control" maxlength="160">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card p-4 mb-3">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-image text-warning me-1"></i> Logo</h2>
                <div class="d-flex align-items-center gap-3 mb-3">
                    @if ($logoUrl)
                        <div class="p-2 rounded-3" style="background: rgba(255,255,255,.95); border: 1px solid var(--dw-border);">
                            <img src="{{ $logoUrl }}" alt="logo" style="max-height:56px; max-width:150px; object-fit:contain; display:block;">
                        </div>
                    @else
                        <div class="brand-badge" style="width:64px;height:64px;border-radius:1rem;">
                            <i class="bi bi-wifi fs-3"></i>
                        </div>
                    @endif
                    <div class="small text-muted">PNG, JPG, SVG or WebP · max 1 MB. Shown on the portal, printed vouchers, receipts, login, and sidebar.</div>
                </div>
                <input type="file" name="logo" accept=".png,.jpg,.jpeg,.svg,.webp" class="form-control mb-2">
                @if ($logoUrl)
                    <div class="form-check"><input type="checkbox" name="remove_logo" value="1" class="form-check-input" id="rm"><label for="rm" class="form-check-label small">Remove current logo</label></div>
                @endif
            </div>

            <div class="card p-4">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-shield-lock text-success me-1"></i> Secrets stay out of this page</h2>
                <p class="small text-muted mb-0">Paystack keys, RouterOS credentials and the app key are intentionally managed in <code>.env</code> / encrypted router credentials — never stored as plain settings.</p>
            </div>
        </div>
    </div>

    <div class="mt-3 text-end">
        <button class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i> Save Settings</button>
    </div>
</form>
@endsection
