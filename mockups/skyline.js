(function livingSkyline() {
    const root   = document.getElementById('slRoot');
    const canvas = document.getElementById('slSky');
    if (!root || !canvas) return;

    const ctx    = canvas.getContext('2d');
    const timeEl = document.getElementById('slTime');
    const greet  = document.getElementById('slGreet');
    const slider = document.getElementById('slHour');
    const still  = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // [hour, sky top, sky bottom, far buildings, middle, near, night amount]
    const KEYS = [
        [0,     '#040816', '#1a2a55', '#18264c', '#101b38', '#070d1f', 1],
        [5,     '#101a40', '#54447a', '#2c2e58', '#1b1e40', '#0c1027', .85],
        [6.5,   '#34497f', '#f6ac7c', '#7d6486', '#4e446a', '#242240', .35],
        [9,     '#2468b4', '#bfe3f7', '#7ba5c9', '#48749e', '#203f60', 0],
        [15,    '#2566ae', '#d3e8f4', '#84a8c6', '#4d7297', '#233e5c', 0],
        [17.75, '#2f3b78', '#f79a5e', '#87587a', '#533b63', '#261c38', .45],
        [19.5,  '#0c1338', '#58407a', '#272b5a', '#181c40', '#0a0e25', .9],
        [24,    '#040816', '#1a2a55', '#18264c', '#101b38', '#070d1f', 1],
    ];

    const mix = (a, b, t) => {
        const rgb = hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));
        const from = rgb(a), to = rgb(b);
        return 'rgb(' + from.map((v, i) => Math.round(v + (to[i] - v) * t)).join(',') + ')';
    };

    function palette(hour) {
        const i = KEYS.findIndex((k, n) => hour >= k[0] && hour <= KEYS[n + 1][0]);
        const a = KEYS[i], b = KEYS[i + 1], t = (hour - a[0]) / (b[0] - a[0]);
        return {
            top:    mix(a[1], b[1], t),
            bottom: mix(a[2], b[2], t),
            layers: [3, 4, 5].map(c => mix(a[c], b[c], t)),
            night:  a[6] + (b[6] - a[6]) * t,
        };
    }

    // Seeded random, so the city keeps the same shape on every visit and resize
    let seed = 7;
    const rand = () => (seed = (seed * 16807) % 2147483647) / 2147483647;

    let W = 0, H = 0, layers = [], stars = [];
    let manualHour = null, mouseX = .5, drift = .5, lastDraw = 0;

    // Bird flocks. start = first position (share of width), y = height (share), dir = 1 right, -1 left
    const flocks = [
        { count: 7, size: 10, speed: 42, start: .30, y: .30, dir: 1 },
        { count: 5, size: 6,  speed: 26, start: .62, y: .42, dir: 1 },
        { count: 3, size: 13, speed: 55, start: .80, y: .17, dir: -1 },
    ].map(f => ({ ...f, x: null, phases: Array.from({ length: f.count }, () => Math.random() * 6.28) }));

    function drawBirds(time, step, night) {
        // Full by day, fading out through dusk, gone at night
        const visible = Math.max(0, Math.min(1, (.75 - night) / .5));
        if (still || !visible) return;

        ctx.save();
        ctx.globalAlpha = visible * .75;
        ctx.strokeStyle = '#141a33';
        ctx.lineCap     = 'round';
        ctx.lineJoin    = 'round';

        flocks.forEach(f => {
            if (f.x === null) f.x = f.start * W;
            f.x += f.speed * f.dir * step;

            // Once the whole flock has left the screen, bring it back from the other side
            const trail = f.count * f.size * 2 + 60;
            if (f.dir > 0 && f.x > W + trail) { f.x = -60; f.y = .12 + Math.random() * .32; }
            if (f.dir < 0 && f.x < -trail)    { f.x = W + 60; f.y = .12 + Math.random() * .32; }

            for (let k = 0; k < f.count; k++) {
                // V formation: bird 0 leads, the others alternate on each side behind it
                const rank  = Math.ceil(k / 2);
                const side  = k % 2 ? 1 : -1;
                const phase = f.phases[k];
                const x     = f.x - f.dir * rank * f.size * 2.8 + Math.sin(time * .7 + phase) * 4;
                const y     = f.y * H + side * rank * f.size * 1.3 + Math.sin(time * 1.3 + phase) * 5;

                // Wing beat, softening now and then into a glide
                const beat = Math.sin(time * (9 - f.size * .3) + phase) * (.6 + .4 * Math.sin(time * .5 + phase));
                const lift = f.size * .75 * beat;

                ctx.lineWidth = Math.max(1.2, f.size * .2);
                ctx.beginPath();
                ctx.moveTo(x - f.size, y - lift);
                ctx.quadraticCurveTo(x - f.size * .45, y - lift * .5 - f.size * .35, x, y);
                ctx.quadraticCurveTo(x + f.size * .45, y - lift * .5 - f.size * .35, x + f.size, y - lift);
                ctx.stroke();
            }
        });

        ctx.restore();
    }

    const currentHour = () => {
        if (manualHour !== null) return manualHour;
        const now = new Date();
        return now.getHours() + now.getMinutes() / 60;
    };

    // Airplane. gap = longest extra distance flown off screen before coming back
    const plane = { x: null, y: .11, start: .46, dir: 1, speed: 75, margin: 320, gap: 900, minY: .06, rangeY: .16 };

    function fly(craft, step) {
        if (craft.x === null) craft.x = craft.start * W;
        craft.x += craft.speed * craft.dir * step;

        const gone = craft.dir > 0 ? craft.x > W + craft.margin : craft.x < -craft.margin;
        if (!gone) return;

        // Next flight: random direction and height, after a short wait off screen
        craft.dir = Math.random() > .5 ? 1 : -1;
        const away = craft.margin + Math.random() * craft.gap;
        craft.x = craft.dir > 0 ? -away : W + away;
        craft.y = craft.minY + Math.random() * craft.rangeY;
    }

    const shape = (color, points) => {
        ctx.fillStyle = color;
        ctx.beginPath();
        points.forEach(([px, py], i) => i ? ctx.lineTo(px, py) : ctx.moveTo(px, py));
        ctx.closePath();
        ctx.fill();
    };

    const lamp = (x, y, color, radius = 2.2) => {
        ctx.save();
        ctx.fillStyle = ctx.shadowColor = color;
        ctx.shadowBlur = 12;
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, 7);
        ctx.fill();
        ctx.restore();
    };

    function drawPlane(time, step, night) {
        if (still) return;
        fly(plane, step);

        const body = mix('#f4f6fb', '#46557f', night);
        const wing = mix('#cfd7e8', '#323f66', night);

        ctx.save();
        ctx.translate(plane.x, plane.y * H + Math.sin(time * .8) * 3);
        ctx.scale(plane.dir, 1); // drawn facing right, mirrored when flying left

        // Vapour trail, mostly seen in daylight
        const trail = ctx.createLinearGradient(-300, 0, -42, 0);
        trail.addColorStop(0, 'rgba(255,255,255,0)');
        trail.addColorStop(1, 'rgba(255,255,255,' + (.55 - .4 * night) + ')');
        ctx.fillStyle = trail;
        ctx.fillRect(-300, 0, 258, 2.5);

        shape(wing, [[2, -2], [-14, -17], [-8, -17], [14, -2]]);    // far wing
        shape(body, [[-30, -3], [-41, -20], [-33, -20], [-18, -4]]); // tail fin

        // Fuselage
        ctx.fillStyle = body;
        ctx.beginPath();
        ctx.moveTo(-40, -3);
        ctx.lineTo(24, -6);
        ctx.quadraticCurveTo(44, -4, 44, 0);
        ctx.quadraticCurveTo(42, 5, 24, 6);
        ctx.lineTo(-26, 5);
        ctx.closePath();
        ctx.fill();

        shape(wing, [[6, 2], [-18, 21], [-10, 21], [20, 2]]);       // near wing
        shape(wing, [[-31, 1], [-43, 9], [-37, 9], [-23, 1]]);      // tail plane

        // Cabin windows
        ctx.fillStyle = night > .4 ? '#ffd28c' : '#35507a';
        for (let wx = -20; wx <= 24; wx += 6) ctx.fillRect(wx, -2.5, 2.5, 2.5);

        // Navigation lights
        lamp(-14, 21, '#ff4b4b');
        if (time % 1.4 < .12) lamp(-38, -20, '#ffffff', 3);

        ctx.restore();
    }

    function build() {
        const ratio = window.devicePixelRatio || 1;
        W = canvas.clientWidth;
        H = canvas.clientHeight;
        if (!W || !H) return;

        canvas.width  = W * ratio;
        canvas.height = H * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

        seed = 7;
        stars = Array.from({ length: 130 }, () => ({ x: rand() * W, y: rand() * H * .6, r: rand() * 1.2 + .3, p: rand() * 6 }));

        // [min height, extra height, min width, max width], far to near
        layers = [[.24, .50, 46, 80], [.16, .42, 60, 104], [.07, .24, 80, 150]].map(([lo, hi, min, max]) => {
            const list = [];
            for (let x = -50; x < W + 50;) {
                const w = min + rand() * (max - min);
                const h = H * (lo + rand() * (hi - lo));
                const windows = [];
                for (let wy = 14; wy < h - 12; wy += 15) {
                    for (let wx = 9; wx < w - 12; wx += 13) {
                        windows.push({ x: wx, y: wy, r: rand(), warm: rand() > .28 });
                    }
                }
                list.push({ x, w, h, windows, crown: rand() });
                x += w + rand() * 14 - 4;
            }
            return list;
        });
    }

    function draw(ms) {
        requestAnimationFrame(draw);

        const resized = canvas.clientWidth !== W || canvas.clientHeight !== H;
        // About 30 frames per second is enough here and easier on laptops
        if (!resized && ms - lastDraw < (still ? 500 : 32)) return;
        // Seconds since the last frame, capped so nothing jumps after switching tabs
        const step = Math.min((ms - lastDraw) / 1000, .1);
        lastDraw = ms;
        if (resized) build();
        if (!W || !H) return;

        const hour = currentHour();
        const c    = palette(hour);
        const time = still ? 0 : ms / 1000;
        drift += (mouseX - drift) * (still ? 0 : .08);

        const sky = ctx.createLinearGradient(0, 0, 0, H);
        sky.addColorStop(0, c.top);
        sky.addColorStop(.85, c.bottom);
        ctx.fillStyle = sky;
        ctx.fillRect(0, 0, W, H);

        // Stars
        ctx.fillStyle = '#fff';
        stars.forEach(s => {
            ctx.globalAlpha = c.night * (.45 + .45 * Math.sin(time * 1.3 + s.p));
            ctx.beginPath();
            ctx.arc(s.x, s.y, s.r, 0, 7);
            ctx.fill();
        });
        ctx.globalAlpha = 1;

        // Sun by day, moon by night
        const day = hour >= 6 && hour < 18;
        const p   = day ? (hour - 6) / 12 : ((hour + 6) % 24) / 12;
        ctx.shadowBlur  = 60;
        ctx.shadowColor = day ? '#ffd9a0' : '#bcd0ff';
        ctx.fillStyle   = day ? '#ffe9c2' : '#eaf0ff';
        ctx.beginPath();
        ctx.arc(W * (.1 + .5 * p), H * (.62 - Math.sin(Math.PI * p) * .46), day ? 34 : 23, 0, 7);
        ctx.fill();
        ctx.shadowBlur = 0;

        // Plane and birds are drawn before the buildings, so they pass behind the taller towers
        drawPlane(time, step, c.night);
        drawBirds(time, step, c.night);

        // Buildings
        layers.forEach((list, l) => {
            const shift = (.5 - drift) * [10, 24, 44][l];
            list.forEach((b, n) => {
                const x = b.x + shift, y = H - b.h;

                ctx.fillStyle = c.layers[l];
                ctx.fillRect(x, y, b.w, b.h);
                if (b.crown > .7) ctx.fillRect(x + b.w * .22, y - 16, b.w * .56, 16);

                if (b.crown > .86) {
                    ctx.fillRect(x + b.w / 2 - 1, y - 52, 2, 38);
                    ctx.fillStyle = 'rgba(255,75,75,' + (.3 + .7 * Math.abs(Math.sin(time * 1.8 + n))) + ')';
                    ctx.beginPath();
                    ctx.arc(x + b.w / 2, y - 53, 2.5, 0, 7);
                    ctx.fill();
                }

                b.windows.forEach(w => {
                    const flicker = .5 + .5 * Math.sin(time * .12 + w.r * 400);
                    const lit = w.r < c.night * (.34 + .22 * flicker);
                    ctx.fillStyle   = lit ? (w.warm ? '#ffd28c' : '#9fd8ff') : 'rgba(255,255,255,.07)';
                    ctx.globalAlpha = lit ? [.45, .7, .95][l] : 1;
                    ctx.fillRect(x + w.x, y + w.y, 5, 7);
                    ctx.globalAlpha = 1;
                });
            });
        });
    }

    function updateClock() {
        const hour = currentHour();
        const h = Math.floor(hour);
        const m = Math.floor((hour - h) * 60 + .01);

        timeEl.textContent = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        greet.textContent  = h >= 5 && h < 12 ? 'Good morning'
                           : h >= 12 && h < 17 ? 'Good afternoon'
                           : h >= 17 && h < 21 ? 'Good evening'
                           : 'Good night';

        if (manualHour === null) slider.value = Math.floor(hour * 4) / 4;
    }

    slider.addEventListener('input', () => { manualHour = Number(slider.value); updateClock(); });
    document.getElementById('slNow').addEventListener('click', () => { manualHour = null; updateClock(); });
    root.addEventListener('mousemove', e => { mouseX = e.clientX / window.innerWidth; });

    updateClock();
    setInterval(updateClock, 1000);
    requestAnimationFrame(draw);
})();
