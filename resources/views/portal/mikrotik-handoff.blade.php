<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connecting to D.WIFI...</title>
</head>
<body style="font-family: system-ui, sans-serif; text-align: center; padding: 48px 16px; background: #f1f5f9;">
    <div style="max-width: 420px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,.08);">
        <h2 style="margin: 0 0 8px;">Connecting to D.WIFI...</h2>
        <p style="color: #64748b; font-size: 14px; margin-bottom: 16px;">
            Authenticating voucher <strong>{{ $username }}</strong> with your Wi-Fi gateway.
        </p>
        <form id="mt-login" method="POST" action="{{ $linkLogin }}">
            <input type="hidden" name="username" value="{{ $username }}">
            <input type="hidden" name="password" value="{{ $password }}">
            <input type="hidden" name="dst" value="{{ $linkOrig ?: route('portal.status') }}">
            <input type="hidden" name="popup" value="true">
            <noscript>
                <button type="submit" style="padding: 10px 20px; font-size: 15px;">Tap to Complete Connection</button>
            </noscript>
        </form>
    </div>
    <script>
        (function () {
            var pin = @json($username);
            try {
                localStorage.setItem('dwifi_saved_voucher', JSON.stringify({
                    pin: pin,
                    packageName: @json($packageName ?? 'D.WIFI'),
                    expiresAt: @json($expiresAtIso ?? null),
                    savedAt: Date.now()
                }));
            } catch (e) {}
            try {
                var exp = new Date(Date.now() + 30 * 86400000).toUTCString();
                document.cookie = 'dwifi_saved_pin=' + encodeURIComponent(pin) + '; expires=' + exp + '; path=/; SameSite=Lax';
            } catch (e) {}
            document.getElementById('mt-login').submit();
        })();
    </script>
</body>
</html>
