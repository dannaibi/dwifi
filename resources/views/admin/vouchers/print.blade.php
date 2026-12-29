@php
    use App\Support\Settings;
    $brand = Settings::get('brand_name', 'D.WIFI');
    $tagline = Settings::get('brand_tagline', 'High-Speed Wi-Fi');
    $support = Settings::get('support_phone');
    $footer = Settings::get('receipt_footer', 'Thank you for choosing ' . $brand . '!');
    $logo = Settings::logoUrl();
    $portalBase = rtrim(config('dwifi.portal_url'), '/');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Vouchers — {{ $batch->batch_code }} ({{ strtoupper($format) }})</title>
    <script src="/js/qrcode.min.js"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        @page { margin: {{ $format === 'a4' ? '8mm' : '2mm' }}; }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            margin: 0; padding: 16px;
            background: #0b1220; color: #0f172a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* On-screen print toolbar */
        .toolbar {
            max-width: 210mm; margin: 0 auto 18px;
            background: #0f172a; color: #f8fafc;
            border: 1px solid rgba(148,163,184,.25);
            border-radius: 14px; padding: 12px 16px;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            box-shadow: 0 12px 30px rgba(0,0,0,.35);
        }
        .toolbar .meta-title { font-weight: 800; font-size: 14px; }
        .toolbar .meta-sub { font-size: 12px; color: #94a3b8; }
        .toolbar .actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .tbtn {
            border: 1px solid rgba(148,163,184,.3); background: rgba(30,41,59,.85); color: #e2e8f0;
            padding: 7px 13px; border-radius: 8px; font-size: 12px; font-weight: 600;
            text-decoration: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
        }
        .tbtn:hover { border-color: #38bdf8; color: #fff; }
        .tbtn.active { background: #0284c7; border-color: #38bdf8; color: #fff; }
        .tbtn.primary { background: linear-gradient(90deg, #06b6d4, #2563eb); border: 0; color: #fff; padding: 8px 16px; }

        .sheet { margin: 0 auto; background: #fff; box-shadow: 0 20px 50px rgba(0,0,0,.45); }
        .qr svg { display: block; width: 100%; height: auto; }

        /* ================= A4 COMMERCIAL CARD SHEET ================= */
        .fmt-a4 .sheet { width: 210mm; padding: 8mm; border-radius: 6px; }
        .fmt-a4 .grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 5mm;
        }
        .fmt-a4 .card {
            border: 1px dashed #94a3b8;
            border-radius: 10px;
            overflow: hidden;
            background: #ffffff;
            display: flex; flex-direction: column;
            page-break-inside: avoid; break-inside: avoid;
            position: relative;
        }
        .fmt-a4 .card-head {
            background: linear-gradient(135deg, #0f172a 0%, #0e7490 65%, #0284c7 100%);
            color: #ffffff;
            padding: 7px 10px;
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
        }
        .fmt-a4 .brand-left { display: flex; align-items: center; gap: 6px; min-width: 0; }
        .fmt-a4 .logo-sq {
            height: 28px; border-radius: 6px;
            background: rgba(255,255,255,.96); padding: 2px 5px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden;
        }
        .fmt-a4 .logo-sq img { height: 24px; width: auto; max-width: 58px; object-fit: contain; display: block; }
        .fmt-a4 .brand-name { font-size: 12px; font-weight: 900; letter-spacing: .05em; line-height: 1.1; }
        .fmt-a4 .pkg-label { font-size: 9.5px; opacity: .88; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .fmt-a4 .price-pill {
            background: #ffffff; color: #0f172a;
            font-size: 11px; font-weight: 900;
            padding: 3px 8px; border-radius: 999px; white-space: nowrap;
            box-shadow: 0 2px 6px rgba(0,0,0,.18);
        }
        .fmt-a4 .specs-bar {
            background: #f1f5f9; border-bottom: 1px solid #e2e8f0;
            padding: 4px 10px;
            display: flex; justify-content: space-between; font-size: 9px; font-weight: 700; color: #334155;
        }
        .fmt-a4 .card-body {
            padding: 8px 10px;
            display: flex; align-items: center; gap: 8px; flex: 1;
        }
        .fmt-a4 .creds {
            flex: 1; min-width: 0;
            background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 7px; padding: 6px 8px;
        }
        .fmt-a4 .cred-lbl { font-size: 7.5px; text-transform: uppercase; letter-spacing: .08em; color: #64748b; font-weight: 700; }
        .fmt-a4 .cred-val {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11.5px; font-weight: 900; letter-spacing: .04em; color: #0f172a;
            margin-bottom: 4px; word-break: break-all;
        }
        .fmt-a4 .cred-val.pin { color: #0284c7; margin-bottom: 0; }
        .fmt-a4 .qr-wrap { width: 19mm; flex-shrink: 0; text-align: center; }
        .fmt-a4 .qr-frame { border: 1px solid #cbd5e1; border-radius: 6px; padding: 3px; background: #fff; }
        .fmt-a4 .qr-cap { font-size: 7px; font-weight: 700; color: #64748b; margin-top: 2px; text-transform: uppercase; }
        .fmt-a4 .card-foot {
            border-top: 1px solid #e2e8f0; padding: 4px 10px;
            display: flex; justify-content: space-between; align-items: center;
            font-size: 7.5px; color: #64748b;
        }

        /* Ink-saver B&W mode for A4 */
        body.ink-saver.fmt-a4 .card-head { background: #ffffff !important; color: #000000 !important; border-bottom: 2px solid #000000; }
        body.ink-saver.fmt-a4 .logo-sq { background: #000 !important; }
        body.ink-saver.fmt-a4 .price-pill { border: 1.5px solid #000; box-shadow: none; }
        body.ink-saver.fmt-a4 .specs-bar, body.ink-saver.fmt-a4 .creds { background: #fff !important; }
        body.ink-saver.fmt-a4 .cred-val.pin { color: #000 !important; }

        /* ================= 80MM & 58MM THERMAL TICKETS ================= */
        .fmt-80mm .sheet { width: 80mm; padding: 3mm; border-radius: 6px; }
        .fmt-58mm .sheet { width: 58mm; padding: 2mm; border-radius: 6px; }
        .fmt-80mm .grid, .fmt-58mm .grid { display: block; }

        .thermal-ticket {
            border-bottom: 1.5px dashed #000;
            padding: 8px 2px 12px;
            margin-bottom: 10px;
            color: #000;
            page-break-inside: avoid; break-inside: avoid;
            text-align: center;
        }
        .thermal-ticket:last-child { border-bottom: 0; margin-bottom: 0; }
        .th-banner {
            background: #000; color: #fff;
            padding: 6px 8px; border-radius: 5px; margin-bottom: 6px;
        }
        .th-brand { font-size: 16px; font-weight: 900; letter-spacing: .08em; }
        .th-sub { font-size: 9px; opacity: .9; }
        .th-pkg { font-size: 13px; font-weight: 800; margin-top: 4px; }
        .th-price { font-size: 17px; font-weight: 900; margin: 2px 0; }
        .th-specs {
            font-size: 10px; font-weight: 700;
            border-top: 1px dashed #000; border-bottom: 1px dashed #000;
            padding: 4px 0; margin: 6px 0;
        }
        .th-box {
            border: 2px solid #000; border-radius: 6px;
            padding: 7px 6px; margin: 7px 0;
        }
        .th-lbl { font-size: 9px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        .th-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 17px; font-weight: 900; letter-spacing: .06em; margin: 2px 0 6px;
        }
        .th-code.pin { margin-bottom: 0; }
        .th-qr { width: 26mm; margin: 8px auto 3px; }
        .fmt-58mm .th-qr { width: 22mm; }
        .fmt-58mm .th-code { font-size: 14px; }
        .th-steps { font-size: 9.5px; line-height: 1.4; margin-top: 6px; text-align: left; }
        .th-foot { font-size: 8.5px; margin-top: 6px; border-top: 1px dotted #000; padding-top: 4px; }

        @media print {
            body { background: #fff !important; padding: 0 !important; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none !important; border-radius: 0 !important; width: auto !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="fmt-{{ $format }}">
<div class="toolbar">
    <div>
        <div class="meta-title">{{ $brand }} · Batch {{ $batch->batch_code }}</div>
        <div class="meta-sub">{{ $batch->package?->name }} ({{ $batch->package?->formattedPrice() }}) · {{ $batch->vouchers->count() }} tickets · Offline QR enabled</div>
    </div>
    <div class="actions">
        @foreach (['a4' => 'A4 Cards', '80mm' => '80mm Thermal', '58mm' => '58mm Thermal'] as $f => $lbl)
            <a class="tbtn {{ $format === $f ? 'active' : '' }}" href="{{ route('admin.vouchers.batch.print', [$batch, 'format' => $f]) }}">{{ $lbl }}</a>
        @endforeach
        @if ($format === 'a4')
            <button type="button" class="tbtn" id="ink-btn" onclick="toggleInk()">Ink-Saver B&amp;W</button>
        @endif
        <button type="button" class="tbtn primary" onclick="window.print()">Print Now</button>
    </div>
</div>

<div class="sheet">
    <div class="grid">
    @foreach ($batch->vouchers as $idx => $v)
        @php $qrUrl = $portalBase . '/portal?u=' . urlencode($v->username) . '&p=' . urlencode($v->revealSecret()); @endphp

        @if ($format === 'a4')
            <article class="card">
                <div class="card-head">
                    <div class="brand-left">
                        <div class="logo-sq">
                            @if ($logo)
                                <img src="{{ $logo }}" alt="">
                            @else
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="#fff"><path d="M12 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-4.95-2.83 1.41 1.41a5 5 0 0 1 7.08 0l1.41-1.41a7 7 0 0 0-9.9 0zm-3.54-3.54 1.41 1.41a10 10 0 0 1 14.16 0l1.41-1.41a12 12 0 0 0-16.98 0z"/></svg>
                            @endif
                        </div>
                        <div style="min-width:0;">
                            <div class="brand-name">{{ $brand }}</div>
                            <div class="pkg-label">{{ $batch->package?->name }}</div>
                        </div>
                    </div>
                    <div class="price-pill">{{ $batch->package?->formattedPrice() }}</div>
                </div>

                <div class="specs-bar">
                    <span>{{ $batch->package?->formattedValidity() }}</span>
                    <span>{{ $batch->package?->formattedSpeed() }}</span>
                    <span>{{ $batch->package?->formattedQuota() }}</span>
                </div>

                <div class="card-body">
                    <div class="creds">
                        <div class="cred-lbl">Voucher Code</div>
                        <div class="cred-val">{{ $v->username }}</div>
                        <div class="cred-lbl">PIN / Password</div>
                        <div class="cred-val pin">{{ $v->revealSecret() }}</div>
                    </div>
                    <div class="qr-wrap">
                        <div class="qr-frame"><div class="qr" data-url="{{ $qrUrl }}"></div></div>
                        <div class="qr-cap">Scan Login</div>
                    </div>
                </div>

                <div class="card-foot">
                    <span>#{{ str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT) }} · Wi-Fi: <strong>{{ $brand }}</strong></span>
                    <span>{{ $support ?: $batch->batch_code }}</span>
                </div>
            </article>
        @else
            <article class="thermal-ticket">
                <div class="th-banner" style="{{ $logo ? 'background:#fff; color:#000; border:2px solid #000;' : '' }}">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="{{ $brand }}" style="max-height:36px; max-width:90%; object-fit:contain; display:block; margin:0 auto 2px;">
                    @else
                        <div class="th-brand">{{ $brand }}</div>
                    @endif
                    <div class="th-sub">{{ $tagline }}</div>
                </div>
                <div class="th-pkg">{{ $batch->package?->name }}</div>
                <div class="th-price">{{ $batch->package?->formattedPrice() }}</div>
                <div class="th-specs">
                    {{ $batch->package?->formattedValidity() }} • {{ $batch->package?->formattedSpeed() }} • {{ $batch->package?->formattedQuota() }}
                </div>
                <div class="th-box">
                    <div class="th-lbl">Voucher Code</div>
                    <div class="th-code">{{ $v->username }}</div>
                    <div class="th-lbl">PIN / Password</div>
                    <div class="th-code pin">{{ $v->revealSecret() }}</div>
                </div>
                <div class="th-qr qr" data-url="{{ $qrUrl }}"></div>
                <div style="font-size:8.5px; font-weight:700;">SCAN QR TO AUTO-FILL LOGIN</div>
                <div class="th-steps">
                    1. Connect to <strong>{{ $brand }}</strong> Wi-Fi<br>
                    2. Open login page or scan QR above<br>
                    3. Enter Code &amp; PIN to browse
                </div>
                <div class="th-foot">
                    Ticket #{{ $idx + 1 }} · Batch {{ $batch->batch_code }}
                    @if ($support)<br>Support: <strong>{{ $support }}</strong>@endif
                </div>
            </article>
        @endif
    @endforeach
    </div>
</div>

<script>
function toggleInk() {
    document.body.classList.toggle('ink-saver');
    document.getElementById('ink-btn').classList.toggle('active');
}
if (typeof qrcode === 'function') {
    document.querySelectorAll('.qr').forEach(function (el) {
        var q = qrcode(0, 'M');
        q.addData(el.dataset.url);
        q.make();
        el.innerHTML = q.createSvgTag({ scalable: true, margin: 0 });
    });
}
</script>
</body>
</html>
