<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order {{ $payment->order_no }} — D.WIFI</title>
    @if ($payment->status !== 'SUCCESS' && $payment->status !== 'FAILED')
        <meta http-equiv="refresh" content="15">
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            background: radial-gradient(circle at top right, #0e7490 0%, #0b1220 55%, #020617 100%);
            color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; padding: 24px 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes popIn { from { opacity: 0; transform: scale(.96); } to { opacity: 1; transform: scale(1); } }
        .card {
            width: 100%; max-width: 560px;
            background: rgba(15, 23, 42, .8); backdrop-filter: blur(18px);
            border: 1px solid rgba(148, 163, 184, .22);
            border-radius: 18px; padding: 26px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .45);
            animation: popIn .35s ease;
        }
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 18px; }
        h1 { margin: 0; font-size: 19px; font-weight: 800; }
        .muted { color: #94a3b8; font-size: 13px; margin-top: 2px; }
        .badge { padding: 5px 12px; border-radius: 999px; font-size: 11px; font-weight: 800; letter-spacing: .05em; }
        .b-ok { background: rgba(34,197,94,.2); color: #86efac; border: 1px solid rgba(34,197,94,.4); }
        .b-warn { background: rgba(245,158,11,.2); color: #fde68a; border: 1px solid rgba(245,158,11,.4); }
        .b-err { background: rgba(239,68,68,.2); color: #fecaca; border: 1px solid rgba(239,68,68,.4); }
        .box { border-radius: 12px; padding: 15px; font-size: 14px; margin-bottom: 14px; }
        .box-ok { background: rgba(22,163,74,.14); border: 1px solid rgba(34,197,94,.35); color: #dcfce7; }
        .box-info { background: rgba(14,165,233,.14); border: 1px solid rgba(56,189,248,.35); color: #e0f2fe; }
        .box-warn { background: rgba(245,158,11,.14); border: 1px solid rgba(251,191,36,.35); color: #fef3c7; display: flex; align-items: center; gap: 12px; }
        .box-err { background: rgba(220,38,38,.16); border: 1px solid rgba(248,113,113,.35); color: #fee2e2; }
        .spinner { width: 22px; height: 22px; border: 3px solid rgba(253,230,138,.3); border-top-color: #fbbf24; border-radius: 50%; animation: spin .9s linear infinite; flex-shrink: 0; }
        .code-box { background: rgba(2,6,23,.65); border: 1px dashed rgba(56,189,248,.5); border-radius: 12px; padding: 16px; text-align: center; margin: 12px 0; }
        .code { font-family: ui-monospace, monospace; font-size: 23px; font-weight: 900; letter-spacing: .06em; color: #38bdf8; }
        .copy-btn { margin-top: 6px; border: 1px solid rgba(148,163,184,.3); background: rgba(15,23,42,.8); color: #e2e8f0; border-radius: 7px; padding: 5px 12px; font-size: 12px; cursor: pointer; }
        label { display: block; font-size: 12px; font-weight: 600; color: #cbd5e1; margin-bottom: 4px; }
        .input { width: 100%; padding: 10px 12px; font-size: 14px; border: 1px solid rgba(148,163,184,.3); background: rgba(2,6,23,.55); color: #fff; border-radius: 9px; margin-bottom: 10px; }
        .btn { display: block; width: 100%; border: 0; border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 700; cursor: pointer; background: linear-gradient(90deg, #06b6d4, #2563eb); color: #fff; text-align: center; text-decoration: none; }
        .back { text-align: center; margin-top: 16px; font-size: 13px; }
        .back a { color: #38bdf8; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
<div class="card">
    <div class="head">
        <div>
            <h1>Order {{ $payment->order_no }}</h1>
            <div class="muted">{{ $payment->package?->name }} — {{ $payment->formattedAmount() }}</div>
        </div>
        <span class="badge {{ $payment->status === 'SUCCESS' ? 'b-ok' : ($payment->status === 'FAILED' ? 'b-err' : 'b-warn') }}">{{ $payment->status }}</span>
    </div>

    @if (session('success')) <div class="box box-ok">{{ session('success') }}</div> @endif
    @if (session('warning')) <div class="box box-warn">{{ session('warning') }}</div> @endif
    @if ($errors->any()) <div class="box box-err">{{ $errors->first() }}</div> @endif

    @if ($payment->status === 'SUCCESS' && $payment->fulfilledVoucher)
        <div class="box box-ok">
            <strong>Payment Verified! Your Voucher PIN Is Ready</strong>
            <div class="code-box">
                <div class="muted">Voucher PIN</div>
                <div class="code">{{ $payment->fulfilledVoucher->username }}</div>
                <button type="button" class="copy-btn" onclick="copyText('{{ $payment->fulfilledVoucher->username }}', this)">Copy Voucher PIN</button>
                <div id="order-qr" style="width:128px;height:128px;margin:14px auto 4px;background:#fff;padding:6px;border-radius:10px;"
                     data-url="{{ rtrim(config('dwifi.portal_url'), '/') }}/portal?pin={{ urlencode($payment->fulfilledVoucher->username) }}"></div>
                <div class="muted" style="font-size:11px;">Scan QR to auto-connect</div>
            </div>
            <div class="muted" style="margin-bottom:10px;">Validity: {{ $payment->package?->formattedValidity() }} ({{ $payment->package?->validity_start_mode }})</div>
            <a href="{{ route('portal.index', ['pin' => $payment->fulfilledVoucher->username]) }}" class="btn">Connect Now</a>
        </div>
        <script src="/js/qrcode.min.js"></script>
        <script>
            (function () {
                var pin = @json($payment->fulfilledVoucher->username);
                try { localStorage.setItem('dwifi_saved_voucher', JSON.stringify({ pin: pin, savedAt: Date.now() })); } catch (e) {}
                try {
                    var exp = new Date(Date.now() + 30 * 86400000).toUTCString();
                    document.cookie = 'dwifi_saved_pin=' + encodeURIComponent(pin) + '; expires=' + exp + '; path=/; SameSite=Lax';
                } catch (e) {}
            })();
            function copyText(txt, btn) {
                if (navigator.clipboard) navigator.clipboard.writeText(txt);
                const old = btn.textContent; btn.textContent = 'Copied!';
                setTimeout(() => btn.textContent = old, 1400);
            }
            (function () {
                var el = document.getElementById('order-qr');
                if (el && typeof qrcode === 'function') {
                    var q = qrcode(0, 'M'); q.addData(el.dataset.url); q.make();
                    el.innerHTML = q.createSvgTag({ scalable: true, margin: 0 });
                } else if (el) { el.style.display = 'none'; }
            })();
        </script>
    @elseif ($payment->method?->code === 'bank_transfer' && ! $payment->bankTransfer)
        <div class="box box-info">
            <strong>Bank Transfer Instructions</strong><br>
            Transfer exactly <strong>{{ $payment->formattedAmount() }}</strong> and use reference <strong>{{ $payment->order_no }}</strong>. Submit your claim below for staff verification.
        </div>
        <form method="POST" action="{{ route('portal.claim-transfer', $payment->order_no) }}" enctype="multipart/form-data">
            @csrf
            <label>Your Bank Name</label>
            <input type="text" name="bank_name" class="input" required>
            <label>Sender Account Name</label>
            <input type="text" name="sender_name" class="input" required>
            <label>Transfer Reference</label>
            <input type="text" name="transfer_reference" class="input" placeholder="Bank session ID / ref" required>
            <label>Receipt / Proof (optional JPG, PNG, PDF)</label>
            <input type="file" name="evidence" class="input" accept=".jpg,.jpeg,.png,.pdf">
            <button type="submit" class="btn">I Have Sent the Transfer</button>
        </form>
    @elseif ($payment->bankTransfer)
        <div class="box box-info">
            Transfer claim <strong>{{ $payment->bankTransfer->transfer_reference }}</strong> is <strong>{{ $payment->bankTransfer->status }}</strong>.
            Staff will verify the actual bank credit before issuing your voucher. Refreshing automatically.
        </div>
    @else
        <div class="box box-warn">
            <span class="spinner"></span>
            <div>Waiting for server-side payment verification. This page refreshes automatically every 15 seconds.</div>
        </div>
    @endif

    <div class="back"><a href="{{ route('portal.index') }}">&larr; Back to Portal</a></div>
</div>
</body>
</html>
