<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Login — D.WIFI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: radial-gradient(circle at top right, #0e7490 0%, #0b1220 55%, #020617 100%);
            display: flex;
            align-items: center;
            overflow: hidden;
            position: relative;
        }
        #bg-3d {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }
        .login-wrap { position: relative; z-index: 2; width: 100%; }
        .login-card {
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 1.25rem;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .5);
            color: #f8fafc;
        }
        .brand-icon {
            width: 56px; height: 56px; border-radius: 1rem;
            background: linear-gradient(135deg, #06b6d4, #3b82f6);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.7rem; color: #fff;
            box-shadow: 0 8px 24px rgba(6,182,212,.45);
        }
        .form-control {
            background: rgba(2, 6, 23, 0.55);
            border: 1px solid rgba(148, 163, 184, 0.28);
            color: #f8fafc;
        }
        .form-control:focus {
            background: rgba(2, 6, 23, 0.75);
            border-color: #06b6d4;
            color: #fff;
            box-shadow: 0 0 0 3px rgba(6,182,212,.2);
        }
        .btn-glow {
            background: linear-gradient(90deg, #06b6d4, #2563eb);
            border: 0;
            color: #fff;
            box-shadow: 0 8px 22px rgba(6,182,212,.35);
            transition: transform .15s ease, filter .15s ease;
        }
        .btn-glow:hover { transform: translateY(-1px); filter: brightness(1.06); color: #fff; }
    </style>
</head>
<body>
<canvas id="bg-3d"></canvas>

<div class="container login-wrap">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card p-4 p-md-4">
                <div class="text-center mb-4">
                    @if ($logoUrl = \App\Support\Settings::logoUrl())
                        <div class="d-inline-block px-3 py-2 rounded-4 mb-3" style="background: rgba(255,255,255,.95); box-shadow: 0 10px 28px rgba(6,182,212,.35);">
                            <img src="{{ $logoUrl }}" alt="{{ \App\Support\Settings::get('brand_name', 'D.WIFI') }}" style="max-height: 68px; max-width: 210px; object-fit: contain; display: block;">
                        </div>
                    @else
                        <div class="brand-icon mb-3"><i class="bi bi-wifi"></i></div>
                        <h2 class="fw-bold mb-1">{{ \App\Support\Settings::get('brand_name', 'D.WIFI') }}</h2>
                    @endif
                    <div class="text-info-emphasis small" style="color:#94a3b8 !important;">ISP Billing &amp; Hotspot Command Center</div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small border-0">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold text-light">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold text-light">Password</label>
                        <input id="password" type="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input id="remember" type="checkbox" name="remember" class="form-check-input">
                        <label for="remember" class="form-check-label small" style="color:#cbd5e1;">Remember me</label>
                    </div>
                    <button type="submit" class="btn btn-glow w-100 fw-semibold py-2">Sign In</button>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ route('portal.index') }}" class="small text-info text-decoration-none">
                        <i class="bi bi-arrow-left"></i> Customer Captive Portal
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js"></script>
<script>
(function () {
    if (typeof THREE === 'undefined') return;
    const canvas = document.getElementById('bg-3d');
    const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(window.innerWidth, window.innerHeight);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(55, window.innerWidth / window.innerHeight, 0.1, 100);
    camera.position.set(0, 6, 16);
    camera.lookAt(0, 0, 0);

    // 3D particle wave representing wireless signal mesh
    const cols = 38, rows = 28, spacing = 0.85;
    const count = cols * rows;
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < cols; i++) {
        for (let j = 0; j < rows; j++) {
            const idx = (i * rows + j) * 3;
            positions[idx] = (i - cols / 2) * spacing;
            positions[idx + 1] = 0;
            positions[idx + 2] = (j - rows / 2) * spacing;
        }
    }
    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const mat = new THREE.PointsMaterial({ color: 0x22d3ee, size: 0.11, transparent: true, opacity: 0.78 });
    const points = new THREE.Points(geo, mat);
    scene.add(points);

    // Floating wireframe icosahedron (core router symbol)
    const ico = new THREE.Mesh(
        new THREE.IcosahedronGeometry(2.2, 1),
        new THREE.MeshBasicMaterial({ color: 0x3b82f6, wireframe: true, transparent: true, opacity: 0.25 })
    );
    ico.position.set(0, 2.5, -2);
    scene.add(ico);

    let mouseX = 0, mouseY = 0;
    window.addEventListener('mousemove', e => {
        mouseX = (e.clientX / window.innerWidth - 0.5) * 2;
        mouseY = (e.clientY / window.innerHeight - 0.5) * 2;
    });
    window.addEventListener('resize', () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
    });

    const clock = new THREE.Clock();
    function animate() {
        requestAnimationFrame(animate);
        const t = clock.getElapsedTime();
        const pos = geo.attributes.position.array;
        for (let i = 0; i < cols; i++) {
            for (let j = 0; j < rows; j++) {
                const idx = (i * rows + j) * 3;
                pos[idx + 1] = Math.sin(i * 0.35 + t * 1.4) * 0.65 + Math.cos(j * 0.35 + t * 1.1) * 0.55;
            }
        }
        geo.attributes.position.needsUpdate = true;
        ico.rotation.y = t * 0.28;
        ico.rotation.x = t * 0.14;
        camera.position.x += (mouseX * 1.8 - camera.position.x) * 0.04;
        camera.position.y += (6 - mouseY * 1.0 - camera.position.y) * 0.04;
        camera.lookAt(0, 0.5, 0);
        renderer.render(scene, camera);
    }
    animate();
})();
</script>
</body>
</html>
