{{-- window.birthdayConfetti(): two confetti cannons over the whole page; does nothing with "reduce motion" on. --}}
@once
    <script>
        window.birthdayConfetti = (function () {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return function () {};
            const canvas = document.createElement('canvas');
            canvas.setAttribute('aria-hidden', 'true');
            canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;z-index:80;pointer-events:none';
            const ctx = canvas.getContext('2d');
            const theme = getComputedStyle(document.documentElement).getPropertyValue('--color-sky-600').trim();
            const colors = [theme || '#ec4899', '#fbbf24', '#34d399', '#60a5fa', '#a78bfa', '#fb7185'];
            const rand = (a, b) => a + Math.random() * (b - a);
            let bits = [], frame = null, last = 0;

            // two cannons from the bottom corners
            function burst(options) {
                // opts: { colors, count, power } (the click event passed by a button has none of these)
                const { colors: palette = colors, count = 260, power = 1 } = options || {};
                if (!canvas.isConnected) document.body.appendChild(canvas);
                const w = canvas.width = window.innerWidth;
                const h = canvas.height = window.innerHeight;
                bits = Array.from({ length: count }, (_, i) => {
                    const left = i % 2 === 0;
                    return {
                        x: left ? 0 : w, y: h,
                        vx: rand(1, w / 90) * (left ? 1 : -1), vy: -rand(h / 90, h / 38) * power,
                        size: rand(6, 12), spin: rand(-.2, .2), angle: rand(0, 6.3),
                        color: palette[i % palette.length],
                    };
                });
                last = performance.now();
                if (!frame) frame = requestAnimationFrame(draw);
            }

            function draw(time) {
                const k = Math.min(3, Math.max(0, (time - last) / 16.7)); // same speed on any refresh rate
                last = time;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                bits = bits.filter(b => b.y < canvas.height + 20 || b.vy < 0);
                for (const b of bits) {
                    b.vy = Math.min(b.vy + .32 * k, 3.5); // gravity, then flutter down slowly
                    b.vx *= Math.pow(.985, k);
                    b.x += b.vx * k; b.y += b.vy * k; b.angle += b.spin * k;
                    ctx.save();
                    ctx.translate(b.x, b.y);
                    ctx.rotate(b.angle);
                    ctx.fillStyle = b.color;
                    ctx.fillRect(-b.size / 2, -b.size / 4, b.size, b.size / 2 * Math.abs(Math.cos(b.angle * 2)) + 1);
                    ctx.restore();
                }
                frame = bits.length ? requestAnimationFrame(draw) : null;
            }

            return burst;
        })();
    </script>
@endonce
