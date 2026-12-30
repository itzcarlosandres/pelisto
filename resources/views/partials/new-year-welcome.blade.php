@php
    $nyYear = \App\Support\SeasonalTheme::newYearTarget();
    $nyIsEve = \App\Support\SeasonalTheme::isNewYearEve();
    $nyIsPreview = \App\Support\SeasonalTheme::previewMode() !== null;
    $nyAutoOpenModal = $nyIsPreview || ! $nyIsEve;
@endphp

<canvas id="ny-confetti-canvas" class="ny-confetti" aria-hidden="true"></canvas>

<div id="ny-welcome-modal"
     class="ny-modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="ny-modal-title"
     hidden>
    <div class="ny-modal">
        <button type="button" class="ny-modal__close" id="ny-modal-close" aria-label="Cerrar bienvenida">
            <x-heroicon-o-x-mark class="size-4" />
        </button>

        <div class="ny-modal__pill">
            <x-heroicon-s-sparkles class="size-3.5" aria-hidden="true" />
            <span id="ny-modal-pill-text">{{ $nyIsEve ? 'Cuenta regresiva · '.$nyYear : 'Año Nuevo · '.$nyYear }}</span>
        </div>

        <h2 id="ny-modal-title" class="ny-modal__title">
            @if($nyIsEve)
                ¡Se acerca el {{ $nyYear }}!
            @else
                ¡Feliz Año Nuevo {{ $nyYear }}!
            @endif
        </h2>

        <p class="ny-modal__lead" id="ny-modal-lead">
            @if($nyIsEve)
                Gracias por acompañarnos este año en {{ $site['name'] }}. Prepara las palomitas para recibir el {{ $nyYear }} con el mejor cine y series.
            @else
                Gracias por acompañarnos otro año de cine y series en {{ $site['name'] }}. Que este {{ $nyYear }} venga cargado de grandes estrenos.
            @endif
        </p>

        @if($nyIsEve)
            <div class="ny-countdown" id="ny-countdown" data-target-year="{{ $nyYear }}">
                <div class="ny-countdown__item">
                    <strong id="ny-cd-hours">00</strong>
                    <span>Horas</span>
                </div>
                <div class="ny-countdown__sep" aria-hidden="true">:</div>
                <div class="ny-countdown__item">
                    <strong id="ny-cd-mins">00</strong>
                    <span>Min</span>
                </div>
                <div class="ny-countdown__sep" aria-hidden="true">:</div>
                <div class="ny-countdown__item">
                    <strong id="ny-cd-secs">00</strong>
                    <span>Seg</span>
                </div>
            </div>
        @endif

        <div class="ny-modal__actions">
            <button type="button" class="ny-btn ny-btn--primary" id="ny-modal-cta">
                <span>{{ $nyIsEve ? 'Ir al catálogo' : 'Empezar el maratón' }}</span>
            </button>
            <a href="{{ route('upcoming.index') }}" class="ny-btn ny-btn--ghost" id="ny-modal-upcoming">
                <span>Explorar estrenos</span>
            </a>
        </div>
    </div>
</div>

<button type="button" class="ny-floating-pill" id="ny-floating-pill" aria-label="Abrir bienvenida de Año Nuevo {{ $nyYear }}">
    <span class="ny-floating-pill__dot" aria-hidden="true"></span>
    <span class="ny-floating-pill__text" id="ny-fab-text">
        @if($nyIsEve)
            Faltan <strong id="ny-fab-timer">00:00:00</strong> para {{ $nyYear }}
        @else
            <strong>¡Feliz {{ $nyYear }}!</strong> · Ver bienvenida
        @endif
    </span>
</button>

<script>
    (() => {
        const isPreview = @json($nyIsPreview);
        const isEve = @json($nyIsEve);
        const autoOpenModal = @json($nyAutoOpenModal);
        const targetYear = @json($nyYear);
        const storageKey = `pm_newyear_seen_${targetYear}_${isEve ? 'eve' : 'day'}`;

        const modal = document.getElementById('ny-welcome-modal');
        const closeBtn = document.getElementById('ny-modal-close');
        const ctaBtn = document.getElementById('ny-modal-cta');
        const upcomingBtn = document.getElementById('ny-modal-upcoming');
        const floatingPill = document.getElementById('ny-floating-pill');

        let alreadySeen = false;
        if (!isPreview) {
            try {
                alreadySeen = localStorage.getItem(storageKey) === '1';
            } catch (e) {}
        }

        const closeModal = () => {
            if (!modal) return;
            modal.classList.remove('is-visible');
            window.setTimeout(() => {
                modal.hidden = true;
            }, 220);
            if (!isPreview) {
                try {
                    localStorage.setItem(storageKey, '1');
                } catch (e) {}
            }
        };

        if (modal && autoOpenModal && !alreadySeen) {
            modal.hidden = false;
            requestAnimationFrame(() => modal.classList.add('is-visible'));
        }

        floatingPill?.addEventListener('click', () => {
            if (!modal) return;
            modal.hidden = false;
            requestAnimationFrame(() => modal.classList.add('is-visible'));
        });

        closeBtn?.addEventListener('click', closeModal);
        ctaBtn?.addEventListener('click', closeModal);
        upcomingBtn?.addEventListener('click', () => {
            if (!isPreview) {
                try {
                    localStorage.setItem(storageKey, '1');
                } catch (e) {}
            }
        });
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
        });

        const cdEl = document.getElementById('ny-countdown');
        const fabTimerEl = document.getElementById('ny-fab-timer');
        const fabTextEl = document.getElementById('ny-fab-text');
        const modalPillEl = document.getElementById('ny-modal-pill-text');
        const modalTitleEl = document.getElementById('ny-modal-title');
        const modalLeadEl = document.getElementById('ny-modal-lead');
        const siteName = @json($site['name']);
        let transitioned = false;
        let triggerBurst = null;

        const switchToNewYear = () => {
            if (transitioned) return;
            transitioned = true;
            if (cdEl) cdEl.hidden = true;
            if (modalPillEl) modalPillEl.textContent = `Año Nuevo · ${targetYear}`;
            if (modalTitleEl) modalTitleEl.textContent = `¡Feliz Año Nuevo ${targetYear}!`;
            if (modalLeadEl) modalLeadEl.textContent = `Gracias por acompañarnos otro año de cine y series en ${siteName}. Que este ${targetYear} venga cargado de grandes estrenos.`;
            if (ctaBtn) {
                const span = ctaBtn.querySelector('span');
                if (span) span.textContent = 'Empezar el maratón';
            }
            if (fabTextEl) {
                fabTextEl.innerHTML = `<strong>¡Feliz ${targetYear}!</strong> · Ver bienvenida`;
            }
            if (typeof triggerBurst === 'function') {
                triggerBurst();
            }
            if (modal && modal.hidden) {
                modal.hidden = false;
                requestAnimationFrame(() => modal.classList.add('is-visible'));
            }
        };

        if (cdEl || fabTimerEl) {
            const hEl = document.getElementById('ny-cd-hours');
            const mEl = document.getElementById('ny-cd-mins');
            const sEl = document.getElementById('ny-cd-secs');
            const target = new Date(`${targetYear}-01-01T00:00:00`).getTime();
            const tick = () => {
                const diff = Math.max(0, target - Date.now());
                const totalHours = Math.floor(diff / 3600000);
                const days = Math.floor(totalHours / 24);
                const hoursNum = days > 0 ? totalHours % 24 : totalHours;
                const hours = String(hoursNum).padStart(2, '0');
                const mins = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                const secs = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                if (hEl) hEl.textContent = days > 0 ? `${days}d ${hours}` : hours;
                if (mEl) mEl.textContent = mins;
                if (sEl) sEl.textContent = secs;
                if (fabTimerEl) {
                    fabTimerEl.textContent = days > 0
                        ? `${days}d ${hours}:${mins}:${secs}`
                        : `${hours}:${mins}:${secs}`;
                }
                if (diff === 0 && !transitioned) {
                    switchToNewYear();
                }
            };
            tick();
            window.setInterval(tick, 1000);
        }

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const canvas = document.getElementById('ny-confetti-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        let w = 0;
        let h = 0;
        const resize = () => {
            w = canvas.width = window.innerWidth;
            h = canvas.height = window.innerHeight;
        };
        resize();
        window.addEventListener('resize', resize, { passive: true });

        const palette = ['#fbbf24', '#818cf8', '#38bdf8', '#f472b6', '#fde68a', '#c4b5fd'];
        const pieces = [];
        const ambientCount = window.innerWidth < 768 ? 22 : 42;
        const burstCount = (!alreadySeen && !isEve) ? (window.innerWidth < 768 ? 45 : 85) : 0;

        for (let i = 0; i < ambientCount; i++) {
            pieces.push({
                x: Math.random() * w,
                y: Math.random() * h,
                w: 5 + Math.random() * 5,
                h: 3 + Math.random() * 4,
                vx: (Math.random() - 0.5) * 0.8,
                vy: 0.7 + Math.random() * 1.1,
                rot: Math.random() * Math.PI * 2,
                vRot: (Math.random() - 0.5) * 0.08,
                color: palette[i % palette.length],
                alpha: 0.35 + Math.random() * 0.45,
                ambient: true,
            });
        }

        const spawnBurst = (count) => {
            for (let i = 0; i < count; i++) {
                const angle = -Math.PI / 2 + (Math.random() - 0.5) * 1.4;
                const speed = 4 + Math.random() * 7;
                pieces.push({
                    x: w / 2 + (Math.random() - 0.5) * 180,
                    y: h * 0.38 + (Math.random() - 0.5) * 60,
                    w: 6 + Math.random() * 6,
                    h: 4 + Math.random() * 4,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed - 2,
                    rot: Math.random() * Math.PI * 2,
                    vRot: (Math.random() - 0.5) * 0.16,
                    color: palette[i % palette.length],
                    alpha: 0.95,
                    ambient: false,
                });
            }
        };

        triggerBurst = () => spawnBurst(window.innerWidth < 768 ? 45 : 85);

        if (burstCount > 0) {
            spawnBurst(burstCount);
        }

        const draw = () => {
            if (document.hidden) {
                requestAnimationFrame(draw);
                return;
            }

            ctx.clearRect(0, 0, w, h);

            for (let i = pieces.length - 1; i >= 0; i--) {
                const p = pieces[i];
                if (!p.ambient) {
                    p.vy += 0.14;
                    p.vx *= 0.99;
                }
                p.x += p.vx;
                p.y += p.vy;
                p.rot += p.vRot;

                if (p.y > h + 16) {
                    if (p.ambient) {
                        p.y = -12;
                        p.x = Math.random() * w;
                    } else {
                        pieces.splice(i, 1);
                        continue;
                    }
                }

                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rot);
                ctx.globalAlpha = p.alpha;
                ctx.fillStyle = p.color;
                ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                ctx.restore();
            }

            requestAnimationFrame(draw);
        };

        requestAnimationFrame(draw);
    })();
</script>
