// Admin panel.
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';
import Alpine from './alpine';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const INK = '#33476d';
const money = (value) => `LKR ${value.toLocaleString('en-US')}`;
const people = (value) => `${value} ${value === 1 ? 'person' : 'people'}`;

function bars(canvas, { labels, values }, { across = false, format }) {
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const amounts = {
        beginAtZero: true,
        border: { display: false },
        grid: { color: '#eae0ca' },
        ticks: { color: INK, precision: 0, maxTicksLimit: 5, callback: (value) => new Intl.NumberFormat('en-US', { notation: 'compact' }).format(value) },
    };
    const names = { border: { color: '#c9bfa8' }, grid: { display: false }, ticks: { color: INK, maxRotation: 0, autoSkipPadding: 12 } };

    return new Chart(canvas, {
        type: 'bar',
        data: { labels, datasets: [{ data: values, backgroundColor: '#0b7d55', hoverBackgroundColor: '#075c3e', borderRadius: 4, maxBarThickness: 28 }] },
        options: {
            indexAxis: across ? 'y' : 'x',
            maintainAspectRatio: false,
            animation: reduced ? false : { duration: 400 },
            interaction: { mode: 'index', intersect: false, axis: across ? 'y' : 'x' },
            scales: across ? { x: amounts, y: names } : { x: names, y: amounts },
            plugins: { tooltip: { displayColors: false, callbacks: { label: (item) => format(item.raw) } } },
        },
    });
}

/** Figures and charts that stay current while the page is open. */
Alpine.data('dashboard', (stats, url) => {
    // Chart.js objects break when Alpine makes them reactive, so they stay out here.
    const drawn = {};
    const styles = { sales: { format: money }, types: { format: money, across: true }, arrivals: { format: people } };

    return {
        ...stats,
        timer: null,

        init() {
            this.$nextTick(() => this.draw());
            this.timer = setInterval(() => this.refresh(), 15_000);
        },
        destroy() {
            clearInterval(this.timer);
            Object.values(drawn).forEach((chart) => chart.destroy());
        },
        isEmpty(key) {
            return !this.charts[key].values.some((value) => value > 0);
        },
        draw() {
            for (const [key, style] of Object.entries(styles)) {
                if (this.isEmpty(key)) continue;
                const { labels, values } = Alpine.raw(this.charts)[key];
                if (drawn[key]) {
                    drawn[key].data.labels = [...labels];
                    drawn[key].data.datasets[0].data = [...values];
                    drawn[key].update();
                } else {
                    drawn[key] = bars(this.$root.querySelector(`[data-chart=${key}]`), { labels: [...labels], values: [...values] }, style);
                }
            }
        },
        async refresh() {
            if (document.hidden) return;
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (response.status === 401) return window.location.reload();
                if (!response.ok) return;
                Object.assign(this, await response.json());
                this.$nextTick(() => this.draw());
            } catch {
                // Offline: keep the last figures.
            }
        },
    };
});

/** Fetches its content again every few seconds, for the check-in monitor. */
Alpine.data('live', (url) => ({
    timer: null,

    init() {
        this.timer = setInterval(async () => {
            if (document.hidden) return;
            try {
                const response = await fetch(url);
                if (response.redirected) return window.location.reload();
                if (response.ok) this.$root.innerHTML = await response.text();
            } catch {
                // Offline: try again next time.
            }
        }, 10_000);
    },
    destroy() {
        clearInterval(this.timer);
    },
}));

Alpine.start();
