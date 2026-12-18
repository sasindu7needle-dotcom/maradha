/** Six code boxes that behave like one field: typing, pasting and phone autofill all work. */
export const otpForm = (wait, failed, statusUrl, status) => ({
    wait,
    failed,
    timers: [],
    // Set once the form is on its way. A second submit would carry the CSRF token
    // that verifying the first one replaced, and end on the "open too long" page.
    sending: false,

    init() {
        this.timers.push(setInterval(() => this.wait > 0 && this.wait--, 1000));
        // Stop asking once the message has arrived or failed.
        if (status === 'queued' || status === 'sent') {
            this.timers.push(setInterval(() => this.poll(), 4000));
        }
    },
    destroy() {
        this.timers.forEach(clearInterval);
    },
    async poll() {
        if (document.hidden) return;
        try {
            const response = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok || response.redirected) return;
            const current = (await response.json()).status;
            this.failed = current === 'failed';
            if (!['queued', 'sent'].includes(current)) clearInterval(this.timers.pop());
        } catch {
            // Offline: try again at the next tick.
        }
    },
    boxes() {
        return [...this.$root.querySelectorAll('[data-digit]')];
    },
    move(index) {
        this.boxes()[index]?.focus();
    },
    fill(index, text) {
        const boxes = this.boxes();
        let digits = text.replace(/\D/g, '');
        // Typing over a filled box gives two digits: keep the new one.
        if (digits.length === 2) digits = digits.slice(-1);
        if (digits === '') {
            boxes[index].value = '';
            return;
        }
        const start = digits.length >= 6 ? 0 : index;
        [...digits].slice(0, 6 - start).forEach((digit, i) => (boxes[start + i].value = digit));
        this.move(Math.min(start + digits.length, 5));
        if (!this.sending && boxes.every((box) => box.value !== '')) this.$refs.form.requestSubmit();
    },
    submit(event) {
        if (this.sending) return event.preventDefault();
        this.sending = true;
    },
    back(index, event) {
        if (event.target.value === '' && index > 0) {
            event.preventDefault();
            this.boxes()[index - 1].value = '';
            this.move(index - 1);
        }
    },
});

/** Live total and guest names. The server works out the real price again. */
export const detailsForm = (tickets, slug, quantity, names) => ({
    slug,
    quantity,
    names,

    init() {
        this.$watch('slug', () => (this.quantity = Math.min(this.quantity, this.max)));
        this.quantity = Math.max(1, Math.min(this.quantity, this.max));
    },
    get ticket() {
        return tickets.find((ticket) => ticket.slug === this.slug);
    },
    get max() {
        return this.ticket?.max ?? 1;
    },
    get total() {
        const cents = (this.ticket?.price ?? 0) * this.quantity;
        return `LKR ${(cents / 100).toLocaleString('en-US', { minimumFractionDigits: cents % 100 ? 2 : 0 })}`;
    },
});

/** The test gateway: spaces out the card number and waits like a real bank. */
export const mockCheckout = () => ({
    processing: false,

    spaced(event) {
        event.target.value = event.target.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})(?=.)/g, '$1 ');
    },
    expiry(event) {
        const digits = event.target.value.replace(/\D/g, '').slice(0, 4);
        event.target.value = digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2)}` : digits;
    },
    pay(form) {
        if (this.processing) return;
        this.processing = true;
        setTimeout(() => form.submit(), 2000);
    },
});
