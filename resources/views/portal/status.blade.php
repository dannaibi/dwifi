@php
    use App\Support\PortalLang as L;
    use App\Support\Settings;
    $brand = Settings::get('brand_name', 'D.WIFI');
@endphp
<!doctype html>
<html lang="{{ L::current() === 'pcm' ? 'en' : L::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#06b6d4">
    <title>Connection Status — {{ $brand }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            background: radial-gradient(circle at top, #0e7490 0%, #0b1220 65%, #020617 100%);
            color: #f8fafc; font-family: system-ui, -apple-system, sans-serif; padding: 24px 16px;
            overflow: hidden; position: relative;
        }
        #confetti { position: fixed; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 1; }
        .card {
            position: relative; z-index: 2;
            width: 100%; max-width: 460px;
            background: rgba(15, 23, 42, .84);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(56, 189, 248, .3);
            border-radius: 20px; padding: 30px 24px;
            box-shadow: 0 24px 60px rgba(0,0,0,.45);
            text-align: center;
            animation: popIn .4s cubic-bezier(.16,1,.3,1);
        }
        @keyframes popIn { from { opacity: 0; transform: scale(.94) translateY(12px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .pulse-wrap { position: relative; width: 78px; height: 78px; margin: 0 auto 14px; display: flex; align-items: center; justify-content: center; }
        .ring { position: absolute; inset: 0; border-radius: 50%; border: 2px solid rgba(34,197,94,.55); animation: ripple 2s infinite ease-out; }
        .ring.r2 { animation-delay: 1s; }
        @keyframes ripple { 0% { transform: scale(.7); opacity: .9; } 100% { transform: scale(1.45); opacity: 0; } }
        .core { width: 58px; height: 58px; border-radius: 50%; background: linear-gradient(135deg, #22c55e, #06b6d4); display: flex; align-items: center; justify-content: center; position: relative; z-index: 2; box-shadow: 0 0 24px rgba(34,197,94,.45); }
        .badge { display: inline-block; background: rgba(34,197,94,.18); color: #86efac; border: 1px solid rgba(34,197,94,.35); padding: 4px 14px; border-radius: 999px; font-size: 11px; font-weight: 800; letter-spacing: .08em; margin-bottom: 8px; }
        h1 { margin: 0 0 4px; font-size: 22px; }
        .sub { color: #94a3b8; font-size: 13px; margin: 0 0 18px; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; text-align: left; margin-bottom: 20px; }
        .tile { background: rgba(2, 6, 23, .52); border: 1px solid rgba(148,163,184,.2); border-radius: 12px; padding: 11px 13px; }
        .tile .k { font-size: 11px; color: #94a3b8; }
        .tile .v { font-size: 14px; font-weight: 700; color: #f8fafc; margin-top: 2px; }
        .btn { display: block; width: 100%; border: 0; background: linear-gradient(90deg, #06b6d4, #2563eb); color: #fff; border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
<canvas id="confetti"></canvas>
<div class="card">
    <div class="pulse-wrap">
        <span class="ring"></span>
        <span class="ring r2"></span>
        <div class="core">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="#fff">
                <path d="M12 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-4.95-2.83 1.41 1.41a5 5 0 0 1 7.08 0l1.41-1.41a7 7 0 0 0-9.9 0zm-3.54-3.54 1.41 1.41a10 10 0 0 1 14.16 0l1.41-1.41a12 12 0 0 0-16.98 0z"/>
            </svg>
        </div>
    </div>
    <div class="badge">{{ L::t('authenticated') }}</div>
    <h1>{{ L::t('welcome') }} {{ $brand }}</h1>
    <p class="sub">{{ L::t('enjoy') }} · <strong style="font-family:monospace; color:#38bdf8;">{{ $voucher->username }}</strong></p>

    <div class="grid">
        <div class="tile"><div class="k">Package</div><div class="v">{{ $voucher->package?->name }}</div></div>
        <div class="tile"><div class="k">Speed</div><div class="v">{{ $voucher->package?->formattedSpeed() }}</div></div>
        <div class="tile"><div class="k">Data Quota</div><div class="v">{{ $voucher->package?->formattedQuota() }}</div></div>
        <div class="tile"><div class="k">Expires</div><div class="v">{{ \App\Support\LocalTime::format($voucher->subscription?->expires_at ?? $voucher->expires_at) }}</div></div>
    </div>

    <p class="sub" style="margin-bottom:10px; color:#86efac; font-size:12px;">
        ✓ Voucher saved on this device for automatic reconnection until expiry
    </p>
    <p class="sub" style="margin-bottom:14px;">
        {{ L::t('support') }}: <strong>{{ Settings::get('support_phone') }}</strong>
        @if ($wa = Settings::whatsappUrl('Hello D.WIFI Support'))
            · <a href="{{ $wa }}" target="_blank" rel="noopener" style="color:#86efac; text-decoration:none; font-weight:700;">WhatsApp</a>
        @endif
    </p>
    <a href="{{ route('portal.index', ['manual' => 1]) }}" class="btn">Back to Portal</a>
    <div style="margin-top:10px;">
        <button type="button" onclick="forgetSavedVoucher()" style="background:none;border:0;color:#94a3b8;font-size:12px;cursor:pointer;text-decoration:underline;">Forget voucher on this device</button>
    </div>
</div>

<script>
(function () {
    var pin = @json($voucher->username);
    try {
        localStorage.setItem('dwifi_saved_voucher', JSON.stringify({
            pin: pin,
            packageName: @json($voucher->package?->name ?? 'D.WIFI'),
            expiresAt: @json(($voucher->subscription?->expires_at ?? $voucher->expires_at)?->toIso8601String()),
            savedAt: Date.now()
        }));
    } catch (e) {}
    try {
        var exp = new Date(Date.now() + 30 * 86400000).toUTCString();
        document.cookie = 'dwifi_saved_pin=' + encodeURIComponent(pin) + '; expires=' + exp + '; path=/; SameSite=Lax';
    } catch (e) {}
})();
function forgetSavedVoucher() {
    try { localStorage.removeItem('dwifi_saved_voucher'); } catch (e) {}
    document.cookie = 'dwifi_saved_pin=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/; SameSite=Lax';
    window.location.href = @json(route('portal.index', ['manual' => 1]));
}
</script>

<script>
/* Lightweight celebration confetti burst (0 dependencies, 100% offline) */
(function () {
    var cv = document.getElementById('confetti');
    if (!cv || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var ctx = cv.getContext('2d'), w = cv.width = window.innerWidth, h = cv.height = window.innerHeight;
    var colors = ['#06b6d4', '#22c55e', '#3b82f6', '#f59e0b', '#a78bfa', '#ec4899'];
    var pieces = [];
    for (var i = 0; i < 65; i++) {
        pieces.push({
            x: w / 2 + (Math.random() - .5) * 140,
            y: h / 2 - 40,
            vx: (Math.random() - .5) * 10,
            vy: -Math.random() * 11 - 3,
            s: Math.random() * 6 + 4,
            r: Math.random() * 360,
            vr: (Math.random() - .5) * 12,
            c: colors[i % colors.length],
            a: 1
        });
    }
    var frames = 0;
    function tick() {
        frames++;
        ctx.clearRect(0, 0, w, h);
        var alive = false;
        pieces.forEach(function (p) {
            p.x += p.vx; p.y += p.vy; p.vy += 0.28; p.r += p.vr;
            if (frames > 70) p.a = Math.max(0, p.a - 0.025);
            if (p.a > 0 && p.y < h + 20) alive = true;
            ctx.save(); ctx.globalAlpha = p.a; ctx.translate(p.x, p.y); ctx.rotate(p.r * Math.PI / 180);
            ctx.fillStyle = p.c; ctx.fillRect(-p.s / 2, -p.s / 2, p.s, p.s * 0.6); ctx.restore();
        });
        if (alive && frames < 160) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
})();
</script>
</body>
</html>
