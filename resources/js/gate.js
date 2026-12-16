// Gate check-in. Everything also works as plain forms if a script fails to load.
import Alpine from './alpine';

let audio;

/** Phones only allow sound after a tap, so this is called from one. */
function unlockSound() {
    audio ??= new (window.AudioContext || window.webkitAudioContext)();
    if (audio.state === 'suspended') audio.resume();
}

/** Two rising notes for "come in", one low buzz for "stop". */
function signal(allowed) {
    navigator.vibrate?.(allowed ? 150 : [250, 100, 250]);
    if (!audio) return;
    const notes = allowed ? [[660, 0, 0.14], [990, 0.14, 0.26]] : [[170, 0, 0.45]];
    for (const [pitch, at, length] of notes) {
        const tone = audio.createOscillator();
        const volume = audio.createGain();
        const start = audio.currentTime + at;
        tone.type = allowed ? 'sine' : 'square';
        tone.frequency.value = pitch;
        volume.gain.setValueAtTime(allowed ? 0.5 : 0.25, start);
        volume.gain.exponentialRampToValueAtTime(0.001, start + length);
        tone.connect(volume).connect(audio.destination);
        tone.start(start);
        tone.stop(start + length);
    }
}

/** Finding a ticket: typing formats itself, and the camera reads the QR code. */
Alpine.data('finder', (prefixes, ticketUrl) => ({
    scanning: false,
    problem: '',
    torch: false,
    torchable: false,
    scanner: null,
    found: false,

    format(event) {
        let code = event.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        const prefix = prefixes.find((prefix) => code.startsWith(prefix));
        if (code.length > 8 && prefix) code = code.slice(prefix.length);
        code = code.slice(0, 8);
        event.target.value = code.length > 4 ? `${code.slice(0, 4)}-${code.slice(4)}` : code;
    },
    async scan() {
        unlockSound();
        this.problem = '';
        if (!navigator.mediaDevices?.getUserMedia) {
            this.problem = 'This browser can\'t open the camera here. The site must be on https. Type the reference instead.';
            return;
        }
        this.scanning = true;
        this.found = false;
        try {
            // Downloaded only when someone scans.
            const { Html5Qrcode, Html5QrcodeSupportedFormats } = await import('html5-qrcode');
            await this.$nextTick();
            this.scanner = new Html5Qrcode('camera', {
                formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
                experimentalFeatures: { useBarCodeDetectorIfSupported: true },
                verbose: false,
            });
            await this.scanner.start({ facingMode: 'environment' }, { fps: 10 }, (text) => this.read(text), () => {});
            this.torchable = this.scanner.getRunningTrackCameraCapabilities().torchFeature().isSupported();
        } catch (error) {
            await this.stop();
            this.problem = String(error).includes('NotAllowed')
                ? 'The camera is blocked. Allow it in the browser settings, or type the reference.'
                : 'The camera could not be opened. Type the reference instead.';
        }
    },
    async read(text) {
        if (this.found) return;
        // Only the token is used. A QR code must never be able to send staff to another site.
        const token = text.match(/\/gate\/t\/([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})$/i)?.[1];
        if (!token) {
            if (this.problem === '') signal(false);
            this.problem = 'That QR code is not one of our tickets.';
            return;
        }
        this.found = true;
        navigator.vibrate?.(60);
        await this.stop();
        window.location.assign(`${ticketUrl}/${token.toLowerCase()}`);
    },
    async toggleTorch() {
        this.torch = !this.torch;
        await this.scanner.getRunningTrackCameraCapabilities().torchFeature().apply(this.torch);
    },
    async stop() {
        try {
            if (this.scanner?.isScanning) await this.scanner.stop();
        } catch {
            // Already stopped.
        }
        this.scanner = null;
        this.scanning = false;
        this.torch = this.torchable = false;
    },
}));

/** Replaces its content with a fresh copy from the server every few seconds. */
Alpine.data('refresh', (url) => ({
    timer: null,

    init() {
        this.timer = setInterval(async () => {
            if (document.hidden) return;
            try {
                const response = await fetch(url);
                // Signed out or deactivated: let the server show the sign-in page.
                if (response.redirected) return window.location.reload();
                if (response.ok) this.$root.innerHTML = await response.text();
            } catch {
                // No signal: keep the last figures.
            }
        }, 10_000);
    },
    destroy() {
        clearInterval(this.timer);
    },
}));

/** Has the guest's code arrived? Plus the wait before another can be sent. */
Alpine.data('delivery', (current, wait, url) => ({
    current,
    wait,
    timers: [],

    init() {
        this.timers.push(setInterval(() => this.wait > 0 && this.wait--, 1000));
        if (current) this.timers.push(setInterval(() => this.poll(), 2000));
    },
    destroy() {
        this.timers.forEach(clearInterval);
    },
    async poll() {
        if (document.hidden || ['read', 'failed'].includes(this.current?.status)) return;
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const latest = await response.json();
            if (latest?.status) this.current = latest;
        } catch {
            // Try again at the next tick.
        }
    },
}));

/** Sends the form in the background, so the result can be heard as well as seen. */
Alpine.data('admission', (max) => ({
    max,
    people: max,
    busy: false,
    allowed: false,
    errors: {},

    async submit(form) {
        if (this.busy) return;
        unlockSound();
        this.busy = true;
        this.errors = {};
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                const { url } = await response.json();
                this.allowed = true;
                signal(true);
                setTimeout(() => window.location.replace(url), 450);
                return;
            }
            signal(false);
            if (response.status === 422) {
                this.errors = (await response.json()).errors;
                // Used, cancelled or over since this page opened: show the red screen.
                if (this.errors.blocked) return window.location.reload();
                form.querySelector('[name=code]')?.select();
            } else if (response.status === 429) {
                this.errors = { general: ['Too many tries. Wait a minute.'] };
            } else {
                return window.location.reload(); // signed out, or the page is too old
            }
        } catch {
            signal(false);
            // The request may or may not have arrived, so don't guess.
            this.errors = { general: ['No connection. Open the ticket again to see whether they were let in.'] };
        }
        this.busy = false;
    },
}));

Alpine.start();
