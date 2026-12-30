import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('siteNavigation', (catalog = 'movies') => ({
    catalog,
    openMenu: null,
    mobileSection: null,
    mobileOpen: false,
    media: null,
    onResize: null,
    previousOverflow: null,
    init() {
        this.media = window.matchMedia('(min-width: 1100px)');
        this.onResize = () => {
            const hadMobile = this.mobileOpen;
            const hadDropdownFocus = this.openMenu && this.$el.querySelector('.site-nav').contains(document.activeElement);
            this.closeAll(false);
            if (hadMobile || hadDropdownFocus) this.$refs.brand.focus();
        };
        this.media.addEventListener('change', this.onResize);
    },
    toggleDropdown(menu) {
        this.openMenu = this.openMenu === menu ? null : menu;
    },
    closeDropdown(restoreFocus = true) {
        const menu = this.openMenu;
        this.openMenu = null;
        if (restoreFocus && menu && this.media.matches) {
            this.$el.querySelector('#nav-' + menu + '-trigger')?.focus();
        }
    },
    openMobile() {
        if (this.media.matches || this.mobileOpen) return;
        this.closeDropdown(false);
        this.previousOverflow = document.documentElement.style.overflow;
        document.documentElement.style.overflow = 'hidden';
        this.mobileOpen = true;
        this.$refs.mobileDialog.showModal();
    },
    closeMobile(restoreFocus = true) {
        if (!this.mobileOpen) return;
        this.$refs.mobileDialog.close();
        this.mobileClosed();
        if (restoreFocus && !this.media.matches) this.$refs.menuTrigger.focus();
    },
    mobileClosed() {
        this.mobileOpen = false;
        this.mobileSection = null;
        if (this.previousOverflow !== null) {
            document.documentElement.style.overflow = this.previousOverflow;
            this.previousOverflow = null;
        }
    },
    closeAll(restoreFocus = false) {
        this.closeDropdown(restoreFocus);
        this.closeMobile(restoreFocus);
    },
    requestSearch() {
        this.closeAll(false);
        this.$dispatch('open-catalog-search');
    },
    destroy() {
        this.closeAll(false);
        this.media?.removeEventListener('change', this.onResize);
    },
}));

Alpine.data('heroSlider', (total, autoplay = true, interval = 8) => ({
    page: 0,
    columns: 1,
    playing: false,
    hovered: false,
    inView: true,
    timer: null,
    observer: null,
    touch: null,
    media: null,
    motion: null,
    onResize: null,
    onMotion: null,
    get pageCount() {
        return Math.ceil(total / this.columns);
    },
    get start() {
        return Math.min(this.page * this.columns, Math.max(0, total - this.columns));
    },
    init() {
        this.motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.onResize = () => {
            this.columns = 1;
            this.page = Math.min(this.page, this.pageCount - 1);
        };
        this.onMotion = () => { if (this.motion.matches) this.playing = false; };
        this.onResize();
        this.playing = autoplay && !this.motion.matches;
        this.motion.addEventListener('change', this.onMotion);
        this.observer = new IntersectionObserver(([entry]) => { this.inView = entry.isIntersecting; });
        this.observer.observe(this.$el);
        this.timer = setInterval(() => {
            if (this.playing && !this.hovered && this.inView && !document.hidden && this.pageCount > 1) this.next();
        }, Math.max(5, Math.min(15, interval)) * 1000);
    },
    destroy() {
        clearInterval(this.timer);
        this.observer?.disconnect();
        this.motion?.removeEventListener('change', this.onMotion);
    },
    isVisible(index) {
        return index >= this.start && index < this.start + this.columns;
    },
    goTo(page) {
        this.page = ((page % this.pageCount) + this.pageCount) % this.pageCount;
    },
    next() { this.goTo(this.page + 1); },
    previous() { this.goTo(this.page - 1); },
    startTouch(event) {
        this.touch = { x: event.changedTouches[0].clientX, y: event.changedTouches[0].clientY };
    },
    endTouch(event) {
        if (!this.touch) return;
        const x = this.touch.x - event.changedTouches[0].clientX;
        const y = this.touch.y - event.changedTouches[0].clientY;
        if (Math.abs(x) > 60 && Math.abs(x) > Math.abs(y) * 1.5) {
            this.playing = false;
            x > 0 ? this.next() : this.previous();
        }
        this.touch = null;
    },
}));

Alpine.data('discoveryPicker', (titles) => ({
    selected: null,
    announcement: '',
    choosing: false,
    inView: false,
    observer: null,
    motion: null,
    onMotion: null,
    init() {
        this.motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.onMotion = () => { this.inView = !this.motion.matches; };
        this.onMotion();
        this.motion.addEventListener('change', this.onMotion);
        this.observer = new IntersectionObserver(([entry]) => {
            this.inView = entry.isIntersecting && !this.motion.matches;
        }, { threshold: 0.15 });
        this.observer.observe(this.$el);
    },
    destroy() {
        this.observer?.disconnect();
        this.motion?.removeEventListener('change', this.onMotion);
    },
    pick() {
        if (this.choosing || !titles.length) return;
        this.choosing = true;
        const alternatives = titles.filter((title) => title.url !== this.selected?.url);
        const options = alternatives.length ? alternatives : titles;
        this.selected = options[Math.floor(Math.random() * options.length)];
        this.announcement = `${this.selected.title}, ${this.selected.type}. Abre la ficha para conocerla.`;
        window.setTimeout(() => { this.choosing = false; }, 320);
    },
}));

Alpine.data('catalogSearch', () => ({
    query: '',
    results: [],
    loading: false,
    error: '',
    sequence: 0,
    openSearch() {
        window.dispatchEvent(new CustomEvent('close-site-navigation'));
        if (!this.$refs.searchDialog.open) this.$refs.searchDialog.showModal();
        this.$nextTick(() => this.$refs.searchInput.focus());
    },
    cancelSearch() {
        this.sequence++;
        this.loading = false;
    },
    clearSearch() {
        this.cancelSearch();
        this.query = '';
        this.results = [];
        this.error = '';
        this.$refs.searchInput.focus();
    },
    async runSearch() {
        const sequence = ++this.sequence;
        const query = this.query.trim();
        this.error = '';
        this.results = [];
        if (query.length < 2) {
            this.loading = false;
            return;
        }
        this.loading = true;
        try {
            const response = await fetch('/buscar?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('search-failed');
            const results = await response.json();
            if (sequence === this.sequence && query === this.query.trim()) this.results = results;
        } catch {
            if (sequence === this.sequence) this.error = 'No pudimos completar la búsqueda. Vuelve a intentarlo.';
        } finally {
            if (sequence === this.sequence) this.loading = false;
        }
    },
}));

Alpine.data('movieActions', () => ({
    message: '',
    error: '',
    sending: false,
    torrentId: null,
    reason: 'dead_link',
    comment: '',
    toastTimer: null,
    notify(message) {
        clearTimeout(this.toastTimer);
        this.message = message;
        this.toastTimer = setTimeout(() => this.message = '', 3500);
    },
    async shareMovie() {
        try {
            await navigator.clipboard.writeText(window.location.href);
            this.notify('Enlace de la película copiado.');
        } catch {
            this.notify('No se pudo copiar. Puedes compartir la dirección de esta página.');
        }
    },
    async trackDownload(id) {
        try {
            const response = await fetch('/torrents/' + id + '/track', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                keepalive: true,
            });
            const data = await response.json().catch(() => null);
            if (response.status === 403 && data?.message) {
                this.notify(data.message);
                setTimeout(() => window.location.reload(), 900);
                return;
            }
            if (data?.quota && data.quota.mode !== 'unlimited') {
                setTimeout(() => window.location.reload(), 1200);
            }
        } catch {}
    },
    async copyMagnet(link) {
        try {
            await navigator.clipboard.writeText(link);
            this.notify('Magnet copiado.');
        } catch {
            this.notify('No se pudo copiar. Usa el botón Abrir magnet.');
        }
    },
    openReport(id) {
        this.torrentId = id;
        this.error = '';
        this.comment = '';
        this.reason = 'dead_link';
        this.$refs.reportDialog.showModal();
    },
    async submitReport() {
        if (this.sending || !this.torrentId) return;
        this.sending = true;
        this.error = '';
        try {
            const response = await fetch('/torrents/' + this.torrentId + '/report', {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ reason: this.reason, comment: this.comment }),
            });
            if (!response.ok) throw new Error('report-failed');
            this.$refs.reportDialog.close();
            this.notify('Reporte enviado. Gracias por ayudarnos a revisar el enlace.');
        } catch {
            this.error = 'No pudimos enviar el reporte. Tu comentario se conserva; vuelve a intentarlo.';
        } finally {
            this.sending = false;
        }
    },
}));

Alpine.data('saveTitle', (initial, endpoint, key) => ({
    saved: initial, busy: false, error: '', key,
    async toggle() {
        if (this.busy) return;
        this.busy = true; this.error = '';
        try {
            const response = await fetch(endpoint, { method: this.saved ? 'DELETE' : 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' }, signal: AbortSignal.timeout(12000) });
            if (!response.ok) throw new Error(response.status === 401 || response.status === 419 ? 'Tu sesión ha caducado. Accede de nuevo para guardar.' : 'No se pudo actualizar tu lista. Inténtalo otra vez.');
            const data = await response.json(); this.saved = data.saved;
            this.$dispatch('saved-title-updated', { key, saved: this.saved });
        } catch (error) { this.error = error.name === 'TimeoutError' ? 'La conexión tarda demasiado. Inténtalo otra vez.' : error.message; }
        finally { this.busy = false; }
    },
}));
Alpine.data('mediaRating', ({ endpoint, value = null, average = null, count = 0 }) => ({
    value, average, count, hover: null, saving: false, celebrating: null, message: '',
    communityLabel() {
        if (!this.count) return 'Sé la primera persona en valorar';
        return `${Number(this.average).toFixed(1)} / 5 · ${this.count} ${this.count === 1 ? 'valoración' : 'valoraciones'}`;
    },
    async rate(score) {
        if (this.saving || score === this.value) return;
        this.saving = true; this.message = '';
        try {
            const response = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ score }), signal: AbortSignal.timeout(12000) });
            if (!response.ok) throw new Error('rating-failed');
            const data = await response.json();
            this.value = data.score; this.average = data.average; this.count = data.count; this.message = data.message; this.celebrating = score;
            window.setTimeout(() => { this.celebrating = null; }, 440);
        } catch {
            this.message = 'No pudimos guardar tu valoración. Inténtalo de nuevo.';
        } finally {
            this.saving = false; this.hover = null;
        }
    },
}));
const accountDraft = () => ({
    dirty: false, sending: false, destination: '',
    guardNavigation(event) {
        const link = event.target.closest('a[href]');
        if (!this.dirty || this.sending || !link || event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0 || link.target === '_blank') return;
        const target = new URL(link.href, location.href);
        if (target.pathname === location.pathname && target.search === location.search) return;
        event.preventDefault(); this.destination = target.href; this.$refs.leaveDialog.showModal();
    },
    guardUnload(event) { if (this.dirty && !this.sending) { event.preventDefault(); event.returnValue = ''; } },
});
Alpine.data('accountForm', accountDraft);
Alpine.data('requestPicker', (initial, endpoint) => ({
    ...accountDraft(),
    ...initial, query: '', results: [], loading: false, sending: false, message: '', available: '', controller: null,
    resetSelection() { this.tmdbId = ''; this.available = ''; },
    clearSearch() { this.controller?.abort(); this.controller = null; this.loading = false; this.query = ''; this.results = []; this.message = ''; this.$refs.queryInput.focus(); },
    select(result) { this.title = result.title; this.year = result.year; this.tmdbId = result.id; this.available = result.available || ''; this.results = []; this.message = ''; this.dirty = true; },
    async search() {
        if (this.query.trim().length < 2) return;
        this.controller?.abort(); this.controller = new AbortController();
        const controller = this.controller; const type = this.type;
        this.loading = true; this.message = ''; this.results = [];
        const timer = setTimeout(() => controller.abort(), 18000);
        try {
            const response = await fetch(endpoint + '?' + new URLSearchParams({ q: this.query, type }), { headers: { Accept: 'application/json' }, signal: controller.signal });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (this.type === type) { this.results = data.results; this.message = this.results.length ? 'Selecciona un resultado para completar los datos.' : 'Sin coincidencias. Puedes completar el pedido manualmente.'; }
        } catch { if (this.controller === controller) this.message = 'No pudimos consultar TMDB. Puedes completar el pedido manualmente.'; }
        finally { clearTimeout(timer); if (this.controller === controller) this.loading = false; }
    },
}));

Alpine.data('membershipConfetti', () => ({
    pieces: [],
    init() {
        const colors = ['#dedaff', '#6366f1', '#f472b6', '#fbbf24', '#34d399', '#60a5fa'];
        this.pieces = Array.from({ length: 70 }, (_, index) => ({
            id: index,
            left: Math.random() * 100,
            delay: Math.random() * 1.6,
            duration: 2.6 + Math.random() * 2.2,
            width: 5 + Math.random() * 7,
            height: 4 + Math.random() * 8,
            color: colors[Math.floor(Math.random() * colors.length)],
            radius: Math.random() > 0.45 ? '50%' : '2px',
            spin: Math.round(Math.random() * 720 - 360),
        }));
        setTimeout(() => { this.pieces = []; }, 7000);
    },
}));

const setupCollectionReveal = (rootEl, selector = '[data-collection-reveal]') => {
    const targets = Array.from(rootEl.querySelectorAll(selector));
    if (!targets.length) return { revealAll: () => {}, cleanup: () => {} };

    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const revealAll = () => {
        targets.forEach((el) => el.classList.add('is-revealed'));
    };

    const syncMotionClass = () => {
        if (motionQuery.matches) {
            document.documentElement.classList.remove('has-collections-motion');
            revealAll();
        } else {
            document.documentElement.classList.add('has-collections-motion');
        }
    };

    syncMotionClass();

    if (motionQuery.matches || typeof IntersectionObserver === 'undefined') {
        revealAll();
        return { revealAll, cleanup: () => {} };
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.05, rootMargin: '0px 0px -24px 0px' },
    );

    const rafId = window.requestAnimationFrame(() => {
        targets.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                el.classList.add('is-revealed');
            } else {
                observer.observe(el);
            }
        });
    });

    const safetyTimer = window.setTimeout(() => {
        revealAll();
        observer.disconnect();
    }, 900);

    const onMotionChange = () => syncMotionClass();
    motionQuery.addEventListener('change', onMotionChange);

    return {
        revealAll,
        cleanup: () => {
            window.cancelAnimationFrame(rafId);
            window.clearTimeout(safetyTimer);
            observer.disconnect();
            motionQuery.removeEventListener('change', onMotionChange);
        },
    };
};

Alpine.data('collectionArchive', (initialTerm = '') => ({
    term: typeof initialTerm === 'string' ? initialTerm : '',
    revealCtrl: null,
    init() {
        this.revealCtrl = setupCollectionReveal(this.$el, '[data-collection-reveal]');
    },
    clearTerm() {
        this.term = '';
        this.$nextTick(() => {
            document.getElementById('collections-search')?.focus();
        });
    },
    destroy() {
        this.revealCtrl?.cleanup();
    },
}));

Alpine.data('collectionExplorer', () => ({
    viewMode: 'timeline',
    order: 'asc',
    activeQuality: 'all',
    revealCtrl: null,
    init() {
        this.revealCtrl = setupCollectionReveal(this.$el, '[data-collection-reveal]');
    },
    setViewMode(mode) {
        if (mode !== 'timeline' && mode !== 'grid') return;
        this.viewMode = mode;
        this.$nextTick(() => this.revealCtrl?.revealAll());
    },
    toggleOrder() {
        this.order = this.order === 'asc' ? 'desc' : 'asc';
        this.$nextTick(() => this.revealCtrl?.revealAll());
    },
    setQuality(quality) {
        this.activeQuality = quality || 'all';
        this.$nextTick(() => this.revealCtrl?.revealAll());
    },
    matchesQuality(qualitiesJson) {
        if (this.activeQuality === 'all') return true;
        let qualities = qualitiesJson;
        if (typeof qualities === 'string') {
            try {
                qualities = JSON.parse(qualities);
            } catch {
                return false;
            }
        }
        return Array.isArray(qualities) && qualities.includes(this.activeQuality);
    },
    destroy() {
        this.revealCtrl?.cleanup();
    },
}));

Alpine.start();
