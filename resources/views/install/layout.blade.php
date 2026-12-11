<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Instalación') · PelículasTorrent</title>
    <style>
        :root { color-scheme: dark; --bg: #070a10; --surface: #111620; --line: #2a3342; --text: #f3f4f8; --muted: #929cad; --accent: #dedaff; --primary: #6366f1; --ok: #34d399; --warn: #fbbf24; --danger: #f87171; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; background: var(--bg); color: var(--text); font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; line-height: 1.5; }
        .install-bg { position: fixed; inset: 0; z-index: -1; background: radial-gradient(900px 500px at 50% -10%, #6366f140, transparent 60%), radial-gradient(700px 400px at 90% 10%, #dedaff17, transparent 60%); }
        .install-shell { width: min(880px, calc(100% - 32px)); margin: 0 auto; padding: 56px 0 96px; }
        .install-hero { text-align: center; margin-bottom: 32px; }
        .install-eyebrow { display: inline-block; padding: 5px 12px; border: 1px solid #dedaff33; border-radius: 999px; color: var(--accent); font-size: 10px; font-weight: 750; letter-spacing: .14em; text-transform: uppercase; background: #dedaff0d; }
        .install-hero h1 { margin: 18px 0 10px; font-size: clamp(30px, 4.5vw, 46px); line-height: 1.1; letter-spacing: -.04em; }
        .install-hero p { max-width: 62ch; margin: 0 auto; color: var(--muted); font-size: 14px; line-height: 1.8; }
        .install-card { padding: clamp(22px, 4vw, 38px); border: 1px solid #ffffff1f; border-radius: 20px; background: linear-gradient(180deg, #111620e6, #0b0f17f2); box-shadow: 0 40px 120px -40px #000; display: grid; gap: 34px; }
        .install-section h2 { margin: 0 0 16px; font-size: 15px; font-weight: 750; letter-spacing: -.01em; }
        .install-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px 16px; }
        .install-grid label, .install-field { display: grid; gap: 7px; font-size: 12px; font-weight: 650; color: #c4ccd7; }
        .install-grid input, .install-grid select { width: 100%; min-height: 46px; padding: 10px 13px; border: 1px solid var(--line); border-radius: 9px; background: #0b0f17; color: var(--text); font: inherit; font-size: 13px; }
        .install-grid input:focus, .install-grid select:focus { outline: 2px solid #c8c2ff; outline-offset: 1px; border-color: transparent; }
        .install-grid input::placeholder { color: #6b7484; }
        .install-hint { margin: 8px 0 0; color: var(--muted); font-size: 12px; line-height: 1.7; }
        .install-checks { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 8px; }
        .install-checks li { display: flex; align-items: flex-start; gap: 9px; padding: 9px 11px; border: 1px solid var(--line); border-radius: 8px; font-size: 12px; color: #c4ccd7; background: #ffffff03; }
        .install-checks small { display: block; margin-top: 2px; color: var(--muted); font-size: 11px; line-height: 1.5; }
        .install-check-icon { flex: none; display: grid; place-items: center; width: 17px; height: 17px; border-radius: 50%; font-size: 10px; font-weight: 800; margin-top: 1px; }
        .install-checks .is-ok .install-check-icon { background: #34d39922; color: var(--ok); }
        .install-checks .is-error { border-color: #f8717145; }
        .install-checks .is-error .install-check-icon { background: #f8717122; color: var(--danger); }
        .install-checks .is-warning { border-color: #fbbf2438; }
        .install-checks .is-warning .install-check-icon { background: #fbbf2422; color: var(--warn); }
        .install-alert { margin-bottom: 22px; padding: 14px 18px; border-left: 2px solid var(--danger); border-radius: 0 8px 8px 0; background: #2a181d; color: #ffd1d1; font-size: 13px; }
        .install-alert ul { margin: 8px 0 0; padding-left: 18px; }
        .install-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; }
        .install-submit { min-height: 50px; padding: 0 26px; border: 0; border-radius: 10px; background: linear-gradient(135deg, #dedaff, #a5b4ff); color: #0b0e14; font: inherit; font-size: 14px; font-weight: 750; cursor: pointer; box-shadow: 0 16px 40px -20px #6366f1; }
        .install-submit:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; }
        .install-actions p { margin: 0; color: var(--muted); font-size: 12px; }
        .install-footer { margin-top: 26px; text-align: center; color: #6b7484; font-size: 11px; }
        .install-success { text-align: center; display: grid; gap: 18px; justify-items: center; }
        .install-success__icon { display: grid; place-items: center; width: 64px; height: 64px; border-radius: 50%; color: #0b0e14; background: linear-gradient(135deg, #dedaff, #a5b4ff); font-size: 30px; }
        .install-success h2 { margin: 0; font-size: 24px; letter-spacing: -.03em; }
        .install-success p { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.8; max-width: 54ch; }
        .install-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 4px; }
        .install-links a { min-height: 44px; display: inline-flex; align-items: center; padding: 0 18px; border-radius: 9px; border: 1px solid var(--line); color: var(--text); text-decoration: none; font-size: 13px; font-weight: 650; }
        .install-links a.is-primary { border: 0; background: linear-gradient(135deg, #dedaff, #a5b4ff); color: #0b0e14; }
        code { padding: 2px 6px; border-radius: 5px; background: #ffffff0d; font-size: 12px; }
    </style>
</head>
<body>
<div class="install-bg" aria-hidden="true"></div>
<main class="install-shell">
    <header class="install-hero">
        <span class="install-eyebrow">PelículasTorrent · Instalación</span>
        <h1>@yield('heading')</h1>
        <p>@yield('subheading')</p>
    </header>
    @if($errors->any())
        <div class="install-alert" role="alert">
            <strong>Revisa estos datos:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
    <footer class="install-footer">El instalador se desactiva automáticamente cuando el proyecto ya está instalado.</footer>
</main>
</body>
</html>
