<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $site['maintenance_title'] ?? 'En mantenimiento' }} — {{ $site['name'] ?? 'PelisMaratón' }}</title>
    <meta name="robots" content="noindex, nofollow">
    @if(!empty($site['favicon']))<link rel="icon" type="image/png" href="{{ asset('storage/'.$site['favicon']) }}">@endif
    <style>
        :root {
            --bg: {{ $site['theme_bg_color'] ?? '#080b11' }};
            --surface: {{ $site['theme_surface_color'] ?? '#111620' }};
            --accent: {{ $site['theme_accent_color'] ?? '#38bdf8' }};
            --primary: {{ $site['theme_primary_color'] ?? '#6366f1' }};
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            min-height: 100%;
            background: var(--bg);
            color: #f1f5f9;
            font-family: "Instrument Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            overflow-x: hidden;
        }
        .stage {
            position: relative;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 32px 20px;
        }
        .orb {
            position: fixed;
            border-radius: 999px;
            filter: blur(90px);
            opacity: 0.35;
            pointer-events: none;
            animation: drift 12s ease-in-out infinite alternate;
        }
        .orb--one {
            width: 420px;
            height: 420px;
            background: radial-gradient(circle, #38bdf8 0%, transparent 70%);
            top: -120px;
            left: -80px;
        }
        .orb--two {
            width: 460px;
            height: 460px;
            background: radial-gradient(circle, var(--primary) 0%, transparent 70%);
            bottom: -140px;
            right: -100px;
            animation-delay: -5s;
        }
        .card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 560px;
            padding: 40px 34px;
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.09);
            background: linear-gradient(180deg, rgba(17, 22, 34, 0.9) 0%, rgba(11, 14, 20, 0.94) 100%);
            box-shadow: 0 30px 70px -20px rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(18px);
            text-align: center;
            animation: enter 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .emblem {
            position: relative;
            width: 84px;
            height: 84px;
            margin: 0 auto 24px;
            display: grid;
            place-items: center;
        }
        .emblem__ring {
            position: absolute;
            inset: 0;
            border-radius: 999px;
            border: 1.5px dashed rgba(56, 189, 248, 0.45);
            animation: spin 16s linear infinite;
        }
        .emblem__core {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.2), rgba(99, 102, 241, 0.2));
            border: 1px solid rgba(125, 211, 252, 0.35);
            color: #7dd3fc;
            box-shadow: 0 10px 25px -8px rgba(56, 189, 248, 0.5);
        }
        .emblem__core svg {
            width: 28px;
            height: 28px;
            animation: pulse-icon 3s ease-in-out infinite;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            border: 1px solid rgba(56, 189, 248, 0.28);
            background: rgba(56, 189, 248, 0.1);
            color: #bae6fd;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .pill__dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #38bdf8;
            box-shadow: 0 0 0 0 rgba(56, 189, 248, 0.7);
            animation: ping 2s infinite;
        }
        h1 {
            margin: 18px 0 12px;
            font-size: clamp(1.6rem, 3.5vw, 2.15rem);
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: #ffffff;
        }
        p {
            margin: 0 auto;
            max-width: 46ch;
            font-size: 14.5px;
            line-height: 1.65;
            color: #94a3b8;
        }
        .eta {
            margin: 18px auto 0;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 13px;
            font-weight: 600;
            color: #e2e8f0;
        }
        .actions {
            margin-top: 28px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 0;
            transition: transform 0.18s ease, background 0.18s ease, box-shadow 0.18s ease;
        }
        .btn--primary {
            background: #38bdf8;
            color: #082f49;
            box-shadow: 0 12px 26px -10px rgba(56, 189, 248, 0.7);
        }
        .btn--primary:hover { background: #7dd3fc; transform: translateY(-1px); }
        .btn--ghost {
            background: rgba(255, 255, 255, 0.06);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .btn--ghost:hover { background: rgba(255, 255, 255, 0.11); transform: translateY(-1px); }
        .admin-link {
            display: inline-block;
            margin-top: 24px;
            font-size: 12px;
            color: #64748b;
            text-decoration: none;
        }
        .admin-link:hover { color: #cbd5e1; }
        @keyframes enter { from { opacity: 0; transform: translateY(14px) scale(0.98); } to { opacity: 1; transform: none; } }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes drift { from { transform: translate(0, 0) scale(1); } to { transform: translate(26px, 18px) scale(1.08); } }
        @keyframes pulse-icon { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.08); } }
        @keyframes ping { 0% { box-shadow: 0 0 0 0 rgba(56, 189, 248, 0.7); } 75%, 100% { box-shadow: 0 0 0 10px rgba(56, 189, 248, 0); } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
    </style>
</head>
<body>
    <main class="stage">
        <div class="orb orb--one" aria-hidden="true"></div>
        <div class="orb orb--two" aria-hidden="true"></div>

        <section class="card" role="status" aria-live="polite">
            <div class="emblem" aria-hidden="true">
                <div class="emblem__ring"></div>
                <div class="emblem__core">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                    </svg>
                </div>
            </div>

            <span class="pill">
                <span class="pill__dot" aria-hidden="true"></span>
                Mantenimiento programado
            </span>

            <h1>{{ $site['maintenance_title'] ?? 'Estamos mejorando la plataforma' }}</h1>
            <p>{{ $site['maintenance_message'] ?? 'Realizamos tareas de mantenimiento para ofrecerte un catálogo más rápido y estable. Volveremos en unos minutos.' }}</p>

            @if(!empty($site['maintenance_eta']))
                <div class="eta">{{ $site['maintenance_eta'] }}</div>
            @endif

            <div class="actions">
                <button type="button" class="btn btn--primary" onclick="window.location.reload()">
                    Comprobar de nuevo
                </button>
                @if(!empty($site['telegram_channel_url']))
                    <a class="btn btn--ghost" href="{{ $site['telegram_channel_url'] }}" target="_blank" rel="noopener noreferrer">
                        Avisos en Telegram
                    </a>
                @endif
            </div>

            <a class="admin-link" href="{{ url('/admin') }}">Acceso administración</a>
        </section>
    </main>
</body>
</html>
