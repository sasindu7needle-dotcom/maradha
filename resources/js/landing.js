const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Time left until the party. The first values are also rendered by the server. */
export const countdown = (startsAt) => ({
    left: 0,
    timer: null,

    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    },
    destroy() {
        clearInterval(this.timer);
    },
    tick() {
        this.left = Math.max(0, Math.floor((new Date(startsAt) - Date.now()) / 1000));
    },
    get days() {
        return Math.floor(this.left / 86400);
    },
    get hours() {
        return Math.floor((this.left % 86400) / 3600);
    },
    get minutes() {
        return Math.floor((this.left % 3600) / 60);
    },
    get seconds() {
        return this.left % 60;
    },
});

/** Keeps "tickets left" and sold-out states current while the page is open. */
export const availability = (initial, url) => ({
    ...initial,
    timer: null,

    init() {
        this.timer = setInterval(() => this.refresh(), 60_000);
    },
    destroy() {
        clearInterval(this.timer);
    },
    async refresh() {
        if (document.hidden) return;

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (response.ok) Object.assign(this, await response.json());
        } catch {
            // Offline: keep showing the last known figures.
        }
    },
    state(slug) {
        return this.types[slug]?.state ?? 'closed';
    },
    leftOf(slug) {
        return this.types[slug]?.left ?? 0;
    },
});

export const slideshow = (count) => ({
    current: 0,
    // Later slides are only downloaded once the page itself has finished loading.
    loaded: false,
    playing: false,
    timer: null,

    init() {
        const start = () => {
            this.loaded = true;
            if (count > 1 && !reducedMotion()) this.play();
        };
        document.readyState === 'complete' ? start() : window.addEventListener('load', start, { once: true });
    },
    destroy() {
        clearInterval(this.timer);
    },
    play() {
        this.playing = true;
        this.timer = setInterval(() => {
            if (!document.hidden) this.current = (this.current + 1) % count;
        }, 6000);
    },
    toggle() {
        if (!this.playing) return this.play();
        this.playing = false;
        clearInterval(this.timer);
    },
});

/** The ticket pop-up follows the address: #tickets opens it and the Back button closes it. */
export const ticketsDialog = () => ({
    init() {
        this.sync();
    },
    sync() {
        const wanted = location.hash === '#tickets';
        if (wanted && !this.$root.open) this.$root.showModal();
        if (!wanted && this.$root.open) this.$root.close();
    },
    clicked(event) {
        // A link to the address we are already at does not fire hashchange.
        if (location.hash === '#tickets' && event.target.closest?.('a[href$="#tickets"]')) this.sync();
    },
    closed() {
        if (location.hash === '#tickets') history.replaceState(history.state, '', location.pathname + location.search);
    },
});

/** Full-screen gallery viewer in a native <dialog>, which handles focus and Escape. */
export const lightbox = (images) => ({
    images,
    index: 0,
    touchX: null,

    get image() {
        return this.images[this.index];
    },
    open(index) {
        this.index = index;
        this.$refs.dialog.showModal();
    },
    step(by) {
        this.index = (this.index + by + this.images.length) % this.images.length;
    },
    swipe(endX) {
        const distance = endX - (this.touchX ?? endX);
        if (Math.abs(distance) > 50) this.step(distance > 0 ? -1 : 1);
        this.touchX = null;
    },
});
