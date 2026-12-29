@php
    use App\Support\Settings;
    $brand = Settings::get('brand_name', 'D.WIFI');
    $tagline = Settings::get('brand_tagline', 'High-Speed Wireless Internet');
    $support = Settings::get('support_phone');
    $footer = Settings::get('receipt_footer', 'Thank you for your patronage!');
    $logo = Settings::logoUrl();
    $width = request('w') === '58' ? '58' : '80';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $sale->receipt_no }} — {{ $brand }}</title>
    <script src="/js/qrcode.min.js"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        @page { margin: 2mm; }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            margin: 0; padding: 18px 12px;
            background: #0b1220; color: #000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .bar {
            max-width: 84mm; margin: 0 auto 14px;
            display: flex; justify-content: center; gap: 8px; flex-wrap: wrap;
        }
        .tbtn {
            border: 1px solid rgba(148,163,184,.35); background: #1e293b; color: #f8fafc;
            padding: 7px 12px; border-radius: 8px; font-size: 12px; font-weight: 600;
            text-decoration: none; cursor: pointer;
        }
        .tbtn.active { background: #0284c7; border-color: #38bdf8; }
        .tbtn.primary { background: linear-gradient(90deg, #06b6d4, #2563eb); border: 0; }

        .paper {
            width: {{ $width === '58' ? '56mm' : '76mm' }};
            margin: 0 auto; background: #fff; padding: 10px 10px 14px;
            border-radius: 6px; box-shadow: 0 18px 40px rgba(0,0,0,.45);
            font-size: {{ $width === '58' ? '11px' : '12px' }};
        }
        .banner {
            background: #000; color: #fff; text-align: center;
            padding: 8px 6px; border-radius: 6px; margin-bottom: 8px;
        }
        .banner .brand { font-size: 18px; font-weight: 900; letter-spacing: .08em; }
        .banner .sub { font-size: 9.5px; opacity: .9; }
        .center { text-align: center; }
        .divider { border-top: 1px dashed #000; margin: 8px 0; }
        .kv { display: flex; justify-content: space-between; gap: 6px; margin: 3px 0; }
        .kv .k { color: #333; }
        .kv .v { font-weight: 700; text-align: right; }
        .total-row {
            display: flex; justify-content: space-between; align-items: center;
            font-size: 14px; font-weight: 900; padding: 5px 0;
            border-top: 1.5px solid #000; border-bottom: 1.5px solid #000; margin: 7px 0;
        }
        .cred-box {
            border: 2px solid #000; border-radius: 7px;
            padding: 8px 6px; margin: 8px 0; text-align: center;
        }
        .cred-lbl { font-size: 9px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        .cred-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: {{ $width === '58' ? '15px' : '18px' }};
            font-weight: 900; letter-spacing: .06em; margin: 2px 0 6px;
        }
        .cred-code.pin { margin-bottom: 0; }
        .qr { width: {{ $width === '58' ? '24mm' : '30mm' }}; margin: 8px auto 3px; }
        .qr svg { display: block; width: 100%; height: auto; }
        .steps { font-size: 10px; line-height: 1.45; margin-top: 6px; }
        .foot { font-size: 9.5px; text-align: center; margin-top: 8px; padding-top: 6px; border-top: 1px dashed #000; }

        @media print {
            body { background: #fff !important; padding: 0 !important; }
            .bar { display: none !important; }
            .paper { box-shadow: none !important; border-radius: 0 !important; padding: 2px !important; }
        }
    </style>
</head>
<body>
<div class="bar">
    <a class="tbtn {{ $width === '80' ? 'active' : '' }}" href="{{ route('cashier.receipt', [$sale, 'w' => '80']) }}">80mm</a>
    <a class="tbtn {{ $width === '58' ? 'active' : '' }}" href="{{ route('cashier.receipt', [$sale, 'w' => '58']) }}">58mm</a>
    <button type="button" class="tbtn primary" onclick="window.print()">Print Receipt</button>
</div>

<div class="paper">
    <div class="banner" style="{{ $logo ? 'background:#fff; color:#000; border:2px solid #000;' : '' }}">
        @if ($logo)
            <img src="{{ $logo }}" alt="{{ $brand }}" style="max-height:42px; max-width:92%; object-fit:contain; display:block; margin:0 auto 3px;">
        @else
            <div class="brand">{{ $brand }}</div>
        @endif
        <div class="sub">{{ $tagline }}</div>
    </div>
    <div class="center" style="font-size:10px;">
        {{ $sale->location?->name }}
        @if ($support)<br>Support: <strong>{{ $support }}</strong>@endif
    </div>

    <div class="divider"></div>
    <div class="kv"><span class="k">Receipt</span><span class="v" style="font-family:monospace;">{{ $sale->receipt_no }}</span></div>
    <div class="kv"><span class="k">Date</span><span class="v">{{ \App\Support\LocalTime::format($sale->sold_at) }}</span></div>
    <div class="kv"><span class="k">Cashier</span><span class="v">{{ $sale->cashier?->name ?? 'Online' }}</span></div>
    <div class="kv"><span class="k">Channel</span><span class="v">{{ $sale->payment?->method?->name }}</span></div>

    <div class="divider"></div>
    <div class="kv"><span class="k">Package</span><span class="v">{{ $sale->voucher?->package?->name }}</span></div>
    <div class="kv"><span class="k">Validity</span><span class="v">{{ $sale->voucher?->package?->formattedValidity() }}</span></div>
    <div class="kv"><span class="k">Speed</span><span class="v">{{ $sale->voucher?->package?->formattedSpeed() }}</span></div>
    <div class="total-row">
        <span>TOTAL PAID</span>
        <span>{{ \App\Support\Money::formatKobo((int) $sale->sale_price_kobo) }}</span>
    </div>

    <div class="cred-box">
        <div class="cred-lbl">Voucher Code</div>
        <div class="cred-code">{{ $sale->voucher?->username }}</div>
        <div class="cred-lbl">PIN / Password</div>
        <div class="cred-code pin">{{ $sale->voucher?->revealSecret() }}</div>
    </div>

    @if ($sale->voucher)
        <div id="rcp-qr" class="qr" data-url="{{ rtrim(config('dwifi.portal_url'), '/') }}/portal?u={{ urlencode($sale->voucher->username) }}&p={{ urlencode($sale->voucher->revealSecret()) }}"></div>
        <div class="center" style="font-size:8.5px; font-weight:700;">SCAN QR TO AUTO-FILL LOGIN</div>
    @endif

    <div class="steps">
        1. Connect to <strong>{{ $brand }}</strong> Wi-Fi<br>
        2. Open the portal or scan the QR above<br>
        3. Tap <strong>Connect</strong> to get online
    </div>
    <div class="foot">{{ $footer }}</div>
</div>

<script>
(function () {
    var el = document.getElementById('rcp-qr');
    if (el && typeof qrcode === 'function') {
        var q = qrcode(0, 'M'); q.addData(el.dataset.url); q.make();
        el.innerHTML = q.createSvgTag({ scalable: true, margin: 0 });
    }
})();
</script>
</body>
</html>
