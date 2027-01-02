@php
    use App\Support\PortalLang as L;
    use App\Support\Settings;
    $brand = Settings::get('brand_name', 'D.WIFI');
    $logo = Settings::logoUrl();
    $banner = Settings::get('portal_banner');
    $welcome = Settings::get('portal_welcome');
@endphp
<!doctype html>
<html lang="{{ L::current() === 'pcm' ? 'en' : L::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#06b6d4">
    <link rel="manifest" href="{{ route('portal.manifest') }}">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $brand }} — Hotspot Portal</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; min-height: 100vh; }
        body { background: #060b18; color: #f8fafc; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; line-height: 1.45; overflow-x: hidden; position: relative; }
        .bg-orbs { position: fixed; inset: 0; overflow: hidden; z-index: 0; pointer-events: none; }
        .orb { position: absolute; border-radius: 50%; filter: blur(80px); opacity: .45; animation: floatOrb 16s infinite ease-in-out alternate; }
        .orb-1 { width: 380px; height: 380px; background: #06b6d4; top: -110px; left: -90px; }
        .orb-2 { width: 340px; height: 340px; background: #3b82f6; bottom: -100px; right: -80px; animation-delay: -5s; }
        .orb-3 { width: 260px; height: 260px; background: #8b5cf6; top: 42%; left: 48%; opacity: .28; animation-delay: -9s; }
        @keyframes floatOrb { 0% { transform: translate(0,0) scale(1); } 100% { transform: translate(35px,28px) scale(1.12); } }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes wifiPulse { 0% { transform: scale(.85); opacity: .9; } 100% { transform: scale(1.65); opacity: 0; } }
        .wrap { position: relative; z-index: 2; }
        .container { max-width: 1080px; margin: 0 auto; padding: 0 16px; }

        .hero { padding: 18px 0 14px; border-bottom: 1px solid rgba(148,163,184,.14); background: rgba(6,11,24,.55); backdrop-filter: blur(12px); margin-bottom: 22px; }
        .hero-inner { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .logo-wrap { position: relative; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; }
        .logo-ring { position: absolute; inset: 0; border-radius: 13px; border: 1.5px solid rgba(34,211,238,.55); animation: wifiPulse 2.4s infinite ease-out; }
        .logo-box { width: 44px; height: 44px; border-radius: 13px; background: linear-gradient(135deg,#06b6d4,#2563eb); display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 20px rgba(6,182,212,.4); position: relative; z-index: 2; overflow: hidden; }
        .logo-box img { width: 100%; height: 100%; object-fit: cover; }
        .brand h1 { margin: 0; font-size: 21px; font-weight: 800; letter-spacing: .05em; }
        .brand p { margin: 0; font-size: 12px; color: #94a3b8; }
        .hero-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .support { font-size: 12px; color: #94a3b8; background: rgba(15,23,42,.65); border: 1px solid rgba(148,163,184,.18); border-radius: 999px; padding: 7px 14px; }
        .support strong { color: #e2e8f0; margin-left: 4px; }
        .lang { background: rgba(15,23,42,.8); color: #e2e8f0; border: 1px solid rgba(148,163,184,.25); border-radius: 999px; padding: 7px 12px; font-size: 12px; outline: none; }

        .banner { background: linear-gradient(90deg, rgba(245,158,11,.2), rgba(236,72,153,.16)); border: 1px solid rgba(251,191,36,.45); color: #fde68a; border-radius: 12px; padding: 11px 15px; font-size: 14px; font-weight: 600; margin-bottom: 14px; animation: fadeUp .4s ease; }
        .welcome { color: #94a3b8; font-size: 13px; margin: 0 0 14px; }

        .mobile-tabs { display: flex; gap: 8px; background: rgba(15,23,42,.75); border: 1px solid rgba(148,163,184,.18); padding: 5px; border-radius: 12px; margin-bottom: 18px; }
        .mobile-tab { flex: 1; border: 0; background: transparent; color: #94a3b8; padding: 10px; border-radius: 9px; font-weight: 700; font-size: 13px; cursor: pointer; transition: all .2s ease; }
        .mobile-tab.active { background: linear-gradient(90deg,#06b6d4,#2563eb); color: #fff; box-shadow: 0 4px 14px rgba(6,182,212,.3); }
        @media (min-width: 860px) { .mobile-tabs { display: none; } }

        .alert { background: rgba(220,38,38,.16); color: #fecaca; border: 1px solid rgba(248,113,113,.4); border-radius: 12px; padding: 12px 15px; font-size: 14px; margin-bottom: 18px; animation: fadeUp .3s ease; }
        .alert.info { background: rgba(14,165,233,.16); color: #e0f2fe; border-color: rgba(56,189,248,.4); }

        .layout { display: grid; grid-template-columns: 1fr; gap: 22px; }
        @media (min-width: 860px) { .layout { grid-template-columns: 390px 1fr; align-items: start; } .tab-section { display: block !important; } }
        .tab-section.hidden-mobile { display: none; }

        .glass { background: rgba(15,23,42,.68); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); border: 1px solid rgba(148,163,184,.2); border-radius: 18px; padding: 24px; box-shadow: 0 18px 50px rgba(0,0,0,.38); animation: fadeUp .45s ease both; }
        .glass h2 { margin: 0 0 4px; font-size: 19px; font-weight: 800; }
        .muted { color: #94a3b8; font-size: 13px; margin: 0 0 18px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #cbd5e1; margin-bottom: 6px; }
        .input { width: 100%; padding: 12px 13px; font-size: 15px; border: 1px solid rgba(148,163,184,.28); border-radius: 10px; background: rgba(2,6,23,.6); color: #fff; outline: none; transition: border-color .18s, box-shadow .18s; }
        .input::placeholder { color: #64748b; }
        .input:focus { border-color: #22d3ee; box-shadow: 0 0 0 3px rgba(34,211,238,.18); }
        .input-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; letter-spacing: .06em; font-weight: 700; text-transform: uppercase; }
        .input-sm { padding: 9px 11px; font-size: 13px; }
        .field { margin-bottom: 14px; }

        .btn { display: inline-block; width: 100%; border: 0; border-radius: 10px; padding: 12px 14px; font-size: 15px; font-weight: 700; cursor: pointer; text-align: center; text-decoration: none; transition: transform .15s ease, box-shadow .18s ease, filter .15s ease; }
        .btn:hover { transform: translateY(-1px); filter: brightness(1.07); }
        .btn:active { transform: translateY(1px); }
        .btn-primary { background: linear-gradient(90deg,#06b6d4,#2563eb); color: #fff; box-shadow: 0 8px 24px rgba(6,182,212,.35); }
        .btn-success { background: linear-gradient(90deg,#10b981,#059669); color: #fff; padding: 9px 10px; font-size: 13px; box-shadow: 0 6px 16px rgba(16,185,129,.28); }
        .btn-outline { background: rgba(15,23,42,.6); color: #38bdf8; border: 1.5px solid rgba(56,189,248,.55); padding: 8px 10px; font-size: 13px; }
        .btn-outline:hover { background: rgba(56,189,248,.12); }

        .tools { margin-top: 16px; padding-top: 14px; border-top: 1px solid rgba(148,163,184,.16); }
        .speed-out { margin-top: 8px; font-size: 13px; color: #cbd5e1; min-height: 18px; }
        .speed-bar { height: 6px; border-radius: 99px; background: rgba(148,163,184,.2); overflow: hidden; margin-top: 6px; display: none; }
        .speed-bar > i { display: block; height: 100%; width: 0; background: linear-gradient(90deg,#06b6d4,#22c55e); transition: width .2s; }
        .device-meta { margin-top: 16px; padding-top: 12px; border-top: 1px solid rgba(148,163,184,.16); font-size: 11px; color: #94a3b8; word-break: break-all; display: flex; align-items: center; gap: 6px; }
        .dot-live { width: 7px; height: 7px; border-radius: 50%; background: #22c55e; display: inline-block; flex-shrink: 0; }

        .section-title { margin: 0 0 14px; font-size: 18px; font-weight: 800; }
        .pkg-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
        @media (min-width: 560px) { .pkg-grid { grid-template-columns: repeat(2, 1fr); } }
        .pkg-card { background: rgba(15,23,42,.66); backdrop-filter: blur(14px); border: 1px solid rgba(148,163,184,.2); border-radius: 16px; padding: 18px; display: flex; flex-direction: column; position: relative; overflow: hidden; box-shadow: 0 10px 28px rgba(0,0,0,.28); transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease; animation: fadeUp .5s ease both; }
        .pkg-card:hover { transform: translateY(-4px); border-color: rgba(34,211,238,.6); box-shadow: 0 16px 36px rgba(6,182,212,.18); }
        .pkg-card.popular { border-color: rgba(34,211,238,.65); background: linear-gradient(160deg, rgba(14,116,144,.32), rgba(15,23,42,.8)); }
        .pop-badge { position: absolute; top: 10px; right: 12px; background: linear-gradient(90deg,#06b6d4,#3b82f6); color: #fff; font-size: 10px; font-weight: 800; padding: 3px 9px; border-radius: 999px; letter-spacing: .06em; text-transform: uppercase; }
        .pkg-name { font-weight: 800; font-size: 16px; }
        .pkg-sub { font-size: 12px; color: #94a3b8; margin-top: 2px; }
        .pkg-price { font-size: 26px; font-weight: 900; margin: 10px 0 8px; background: linear-gradient(90deg,#38bdf8,#818cf8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .pkg-specs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
        .spec-chip { font-size: 11px; color: #cbd5e1; background: rgba(2,6,23,.55); border: 1px solid rgba(148,163,184,.18); border-radius: 999px; padding: 3px 9px; }
        .btn-row { display: flex; gap: 8px; } .btn-row .btn { flex: 1; }
        .footer { text-align: center; padding: 34px 0 42px; font-size: 13px; color: #64748b; }
        .footer a { color: #38bdf8; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
<div class="bg-orbs" aria-hidden="true"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>

<div class="wrap">
    <header class="hero">
        <div class="container hero-inner">
            <div class="brand">
                @if ($logo)
                    <div style="background: rgba(255,255,255,.96); padding: 6px 12px; border-radius: 12px; box-shadow: 0 6px 22px rgba(6,182,212,.35);">
                        <img src="{{ $logo }}" alt="{{ $brand }}" style="height: 44px; width: auto; max-width: 170px; object-fit: contain; display: block;">
                    </div>
                    <div>
                        <p style="font-size:13px; color:#cbd5e1; font-weight:600;">{{ Settings::get('brand_tagline') }}</p>
                    </div>
                @else
                    <div class="logo-wrap">
                        <span class="logo-ring"></span>
                        <div class="logo-box" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="#fff"><path d="M12 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-4.95-2.83 1.41 1.41a5 5 0 0 1 7.08 0l1.41-1.41a7 7 0 0 0-9.9 0zm-3.54-3.54 1.41 1.41a10 10 0 0 1 14.16 0l1.41-1.41a12 12 0 0 0-16.98 0z"/></svg>
                        </div>
                    </div>
                    <div>
                        <h1>{{ $brand }}</h1>
                        <p>{{ Settings::get('brand_tagline') }}</p>
                    </div>
                @endif
            </div>
            <div class="hero-right">
                <select class="lang" aria-label="Language" onchange="location.href='{{ url('/portal/lang') }}/' + this.value">
                    @foreach (L::LANGUAGES as $code => $name)
                        <option value="{{ $code }}" @selected(L::current() === $code)>🌐 {{ $name }}</option>
                    @endforeach
                </select>
                @if (Settings::get('support_phone'))
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', Settings::get('support_phone')) }}" class="support" style="text-decoration:none;">📞 {{ L::t('support') }}:<strong>{{ Settings::get('support_phone') }}</strong></a>
                @endif
                @if ($wa = Settings::whatsappUrl('Hello D.WIFI Support, I need help with Wi-Fi access.'))
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="support" style="text-decoration:none; border-color:rgba(34,197,94,.45); color:#86efac;">💬 WhatsApp:<strong>{{ Settings::get('whatsapp_phone', Settings::get('support_phone')) }}</strong></a>
                @endif
            </div>
        </div>
    </header>

    <main class="container">
        @if ($banner)<div class="banner">📢 {{ $banner }}</div>@endif
        @if ($welcome)<p class="welcome">{{ $welcome }}</p>@endif
        @if ($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
        @if (session('check_result'))<div class="alert info">{{ session('check_result') }}</div>@endif

        <div class="mobile-tabs">
            <button type="button" class="mobile-tab active" onclick="showTab('voucher', this)">{{ L::t('tab_voucher') }}</button>
            <button type="button" class="mobile-tab" onclick="showTab('buy', this)">{{ L::t('tab_buy') }}</button>
        </div>

        <div class="layout">
            <section class="glass tab-section" id="sec-voucher">
                <h2>{{ L::t('connect_title') }}</h2>
                <p class="muted">{{ L::t('connect_sub') }}</p>

                <div id="saved-banner" style="display:none; background:rgba(16,185,129,.15); border:1px solid rgba(52,211,153,.45); border-radius:12px; padding:12px 14px; margin-bottom:14px; font-size:13px; color:#d1fae5;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <div>
                            <strong id="saved-title">Saved voucher found on this device</strong>
                            <div id="saved-sub" style="font-size:12px; color:#a7f3d0; margin-top:2px;"></div>
                        </div>
                        <button type="button" id="saved-forget-btn" style="background:rgba(15,23,42,.65); color:#fecaca; border:1px solid rgba(248,113,113,.45); border-radius:8px; padding:5px 10px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap;">Switch PIN</button>
                    </div>
                </div>
                <div id="expired-banner" style="display:none; background:rgba(245,158,11,.15); border:1px solid rgba(251,191,36,.45); border-radius:12px; padding:11px 14px; margin-bottom:14px; font-size:13px; color:#fde68a;"></div>

                <form id="voucher-login-form" method="POST" action="{{ route('portal.voucher-login') }}">
                    @csrf
                    <input type="hidden" name="link_login" id="link_login_input" value="{{ $mikrotik['link_login'] }}">
                    <input type="hidden" name="link_orig" value="{{ $mikrotik['link_orig'] }}">
                    @if (request('p'))
                        <input type="hidden" name="password" value="{{ request('p') }}">
                    @endif
                    <div class="field">
                        <label for="username">{{ L::t('voucher_pin') }}</label>
                        <input id="username" type="text" name="username" value="{{ old('username', request('pin', request('u'))) }}" placeholder="e.g. DW-XXXXYYYY" class="input input-code" style="font-size:17px; padding:14px; text-align:center;" required autocomplete="off" autocapitalize="characters">
                    </div>
                    <button type="submit" id="connect-submit-btn" class="btn btn-primary">{{ L::t('connect_btn') }}</button>
                </form>

                <div class="tools">
                    <form method="POST" action="{{ route('portal.check-voucher') }}">
                        @csrf
                        <label for="check-code">{{ L::t('check_title') }}</label>
                        <div style="display:flex; gap:8px;">
                            <input id="check-code" type="text" name="code" placeholder="Enter Voucher PIN…" class="input input-sm input-code" required>
                            <button type="submit" class="btn btn-outline" style="width:auto; padding:8px 14px; white-space:nowrap;">{{ L::t('check_btn') }}</button>
                        </div>
                    </form>
                    <div style="margin-top:14px;">
                        <button type="button" class="btn btn-outline" id="speed-btn">⚡ {{ L::t('speed_test') }}</button>
                        <div class="speed-bar" id="speed-bar"><i></i></div>
                        <div class="speed-out" id="speed-out"></div>
                    </div>
                </div>

                @if ($mikrotik['mac'] || $mikrotik['ip'])
                    <div class="device-meta"><span class="dot-live"></span><span>Device: {{ $mikrotik['ip'] ?: '—' }} {{ $mikrotik['mac'] ? '(' . $mikrotik['mac'] . ')' : '' }}</span></div>
                @endif
            </section>

            <section class="tab-section hidden-mobile" id="sec-buy">
                <h2 class="section-title">{{ L::t('choose_pkg') }}</h2>
                <div class="pkg-grid">
                    @foreach ($packages as $i => $pkg)
                        @php $isPopular = $loop->count >= 3 && $i === 2; @endphp
                        <div class="pkg-card {{ $isPopular ? 'popular' : '' }}" style="animation-delay: {{ $i * 0.06 }}s;">
                            @if ($isPopular)<span class="pop-badge">{{ L::t('popular') }}</span>@endif
                            <div class="pkg-name">{{ $pkg->name }}</div>
                            <div class="pkg-sub">{{ $pkg->formattedValidity() }} • {{ $pkg->device_limit }} device{{ $pkg->device_limit > 1 ? 's' : '' }}</div>
                            <div class="pkg-price">{{ $pkg->formattedPrice() }}</div>
                            <div class="pkg-specs">
                                <span class="spec-chip">⚡ {{ $pkg->formattedSpeed() }}</span>
                                <span class="spec-chip">∞ {{ $pkg->formattedQuota() }}</span>
                            </div>
                            <form method="POST" action="{{ route('portal.checkout', $pkg) }}" style="margin-top:auto;">
                                @csrf
                                <div class="field" style="margin-bottom:8px;"><input type="tel" name="phone" class="input input-sm" placeholder="{{ L::t('phone') }}" required></div>
                                <div class="field" style="margin-bottom:10px;"><input type="email" name="email" class="input input-sm" placeholder="{{ L::t('email') }}"></div>
                                <div class="btn-row">
                                    <button type="submit" name="method" value="paystack" class="btn btn-success">{{ L::t('pay_online') }}</button>
                                    <button type="submit" name="method" value="bank_transfer" class="btn btn-outline">{{ L::t('transfer') }}</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="footer">{{ L::t('staff') }} <a href="{{ route('login') }}">{{ L::t('staff_link') }}</a></div>
    </main>
</div>

<script>
function showTab(name, btn) {
    document.querySelectorAll('.mobile-tab').forEach(function (b) { b.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('sec-voucher').classList.toggle('hidden-mobile', name !== 'voucher');
    document.getElementById('sec-buy').classList.toggle('hidden-mobile', name !== 'buy');
}

/* Saved-device voucher auto-reconnect (auto-clears on expiry) */
(function () {
    var STORAGE_KEY = 'dwifi_saved_voucher';
    var COOKIE_KEY = 'dwifi_saved_pin';
    var form = document.getElementById('voucher-login-form');
    var pinInput = document.getElementById('username');
    var linkLogin = (document.getElementById('link_login_input') || {}).value || '';
    var savedBanner = document.getElementById('saved-banner');
    var savedTitle = document.getElementById('saved-title');
    var savedSub = document.getElementById('saved-sub');
    var forgetBtn = document.getElementById('saved-forget-btn');
    var expiredBanner = document.getElementById('expired-banner');
    var hasServerError = {{ $errors->any() ? 'true' : 'false' }};
    var manualMode = new URLSearchParams(window.location.search).get('manual') === '1';
    var autoTimer = null;

    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }
    function setCookie(name, val, days) {
        var exp = new Date(Date.now() + days * 86400000).toUTCString();
        document.cookie = name + '=' + encodeURIComponent(val) + '; expires=' + exp + '; path=/; SameSite=Lax';
    }
    function clearSaved() {
        try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
        setCookie(COOKIE_KEY, '', -1);
    }
    function savePin(pin) {
        if (!pin) return;
        var clean = pin.trim().toUpperCase();
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify({ pin: clean, savedAt: Date.now() })); } catch (e) {}
        setCookie(COOKIE_KEY, clean, 30);
    }
    function loadSavedPin() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                var parsed = JSON.parse(raw);
                if (parsed && parsed.pin) return String(parsed.pin).trim().toUpperCase();
            }
        } catch (e) {}
        return getCookie(COOKIE_KEY).trim().toUpperCase();
    }

    if (form && pinInput) {
        form.addEventListener('submit', function () {
            if (pinInput.value.trim()) savePin(pinInput.value);
        });
    }

    if (forgetBtn) {
        forgetBtn.addEventListener('click', function () {
            if (autoTimer) { clearTimeout(autoTimer); autoTimer = null; }
            clearSaved();
            if (savedBanner) savedBanner.style.display = 'none';
            if (pinInput) { pinInput.value = ''; pinInput.focus(); }
        });
    }

    // If server rejected the saved voucher (e.g. expired/voided/invalid), clear it
    var savedPin = loadSavedPin();
    if (hasServerError) {
        if (savedPin && pinInput && pinInput.value.trim().toUpperCase() === savedPin) {
            clearSaved();
        }
        return;
    }

    // Respect explicit QR/query PIN (?pin=... or ?u=...) first
    if (pinInput && pinInput.value.trim() !== '') {
        if (linkLogin && !manualMode) {
            savePin(pinInput.value);
            if (savedBanner) {
                savedBanner.style.display = 'block';
                savedTitle.textContent = 'Connecting voucher ' + pinInput.value.trim().toUpperCase() + '…';
                savedSub.textContent = 'Auto-connecting from QR code.';
            }
            autoTimer = setTimeout(function () { form.submit(); }, 700);
        }
        return;
    }

    if (!savedPin || manualMode || !form || !pinInput) return;

    fetch('{{ route('portal.voucher-status-api') }}?pin=' + encodeURIComponent(savedPin), {
        headers: { 'Accept': 'application/json' },
        cache: 'no-store'
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data && data.valid) {
            pinInput.value = savedPin;
            savedBanner.style.display = 'block';
            var expText = data.expires_human ? (' · Expires ' + data.expires_human) : '';
            if (linkLogin) {
                savedTitle.textContent = 'Auto-reconnecting ' + savedPin + '…';
                savedSub.textContent = (data.package || 'Active plan') + expText;
                autoTimer = setTimeout(function () { form.submit(); }, 900);
            } else {
                savedTitle.textContent = 'Saved voucher ready: ' + savedPin;
                savedSub.textContent = (data.package || 'Active plan') + expText + ' — tap Connect to reconnect.';
            }
        } else if (data && data.expired) {
            clearSaved();
            if (expiredBanner) {
                expiredBanner.style.display = 'block';
                expiredBanner.textContent = 'Your previous saved voucher (' + savedPin + ') has expired. Please enter a new Voucher PIN or choose a package.';
            }
        }
    })
    .catch(function () {});
})();

/* Speed test: downloads ~600 KB from this portal and reports Mbps */
(function () {
    var btn = document.getElementById('speed-btn'); if (!btn) return;
    btn.addEventListener('click', function () {
        var out = document.getElementById('speed-out'), bar = document.getElementById('speed-bar'), fill = bar.firstElementChild;
        btn.disabled = true; bar.style.display = 'block'; fill.style.width = '5%'; out.textContent = '…';
        var t0 = performance.now();
        fetch('{{ route('portal.speedtest') }}?t=' + Date.now(), { cache: 'no-store' }).then(function (r) {
            var total = 600 * 1024, got = 0, reader = r.body.getReader();
            return reader.read().then(function pump(res) {
                if (res.done) return got;
                got += res.value.length; fill.style.width = Math.min(100, got / total * 100) + '%';
                return reader.read().then(pump);
            });
        }).then(function (bytes) {
            var secs = Math.max(0.05, (performance.now() - t0) / 1000);
            out.textContent = '≈ ' + ((bytes * 8) / secs / 1e6).toFixed(1) + ' Mbps (local link to portal)';
        }).catch(function () { out.textContent = '—'; }).finally(function () { btn.disabled = false; });
    });
})();
</script>
</body>
</html>
