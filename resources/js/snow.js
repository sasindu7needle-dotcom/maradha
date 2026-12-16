/**
 * Slow snow with a few gold sparks over the hero, or only sparks with data-snow="gold". Stops when the hero is off
 * screen or the tab is hidden, and never starts if reduced motion is requested.
 */
export function startSnow(canvas) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const context = canvas.getContext('2d');
    let width;
    let height;
    let flakes = [];
    let frame = null;
    let previous = 0;

    const flake = () => ({
        x: Math.random() * width,
        y: Math.random() * height,
        radius: 0.6 + Math.random() * 1.9,
        speed: 14 + Math.random() * 26, // pixels per second
        sway: Math.random() * Math.PI * 2,
        gold: canvas.dataset.snow === 'gold' || Math.random() < 0.18,
    });

    const resize = () => {
        const scale = Math.min(window.devicePixelRatio || 1, 1.5);
        width = canvas.clientWidth;
        height = canvas.clientHeight;
        canvas.width = width * scale;
        canvas.height = height * scale;
        context.setTransform(scale, 0, 0, scale, 0, 0);
        flakes = Array.from({ length: Math.min(90, Math.round((width * height) / 13000)) }, flake);
    };

    const draw = (now) => {
        frame = requestAnimationFrame(draw);
        if (now - previous < 30) return; // 30 frames a second is plenty for slow snow

        const elapsed = Math.min((now - previous) / 1000, 0.1);
        previous = now;
        context.clearRect(0, 0, width, height);

        for (const f of flakes) {
            f.y += f.speed * elapsed;
            f.sway += elapsed;
            if (f.y > height + 4) Object.assign(f, flake(), { y: -4 });

            context.globalAlpha = f.gold ? 0.45 + 0.45 * Math.sin(f.sway * 2.2) : 0.3 + f.radius * 0.2;
            context.fillStyle = f.gold ? '#dfc389' : '#f7f1e3';
            context.beginPath();
            context.arc(f.x + Math.sin(f.sway) * 9, f.y, f.radius, 0, Math.PI * 2);
            context.fill();
        }
    };

    let onScreen = false;
    const update = () => {
        const run = onScreen && !document.hidden;
        if (run && frame === null) {
            previous = performance.now();
            frame = requestAnimationFrame(draw);
        } else if (!run && frame !== null) {
            cancelAnimationFrame(frame);
            frame = null;
        }
    };

    new ResizeObserver(resize).observe(canvas);
    new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        update();
    }).observe(canvas);
    document.addEventListener('visibilitychange', update);
}
