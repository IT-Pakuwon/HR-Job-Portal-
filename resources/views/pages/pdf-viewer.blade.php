<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="referrer" content="no-referrer">
    <title>{{ $fileName }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #525659; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #e5e7eb; }
        .bar { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; gap: 8px; padding: 8px 12px; background: #202124; font-size: 13px; }
        .name { flex: 1; min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
        .bar button, .bar a { border: 0; border-radius: 6px; padding: 6px 10px; background: #3c4043; color: #fff; font: inherit; text-decoration: none; cursor: pointer; white-space: nowrap; }
        .bar button:hover:enabled, .bar a:hover { background: #5f6368; }
        .bar button:disabled { opacity: .4; cursor: default; }
        #zoomLabel, #pageLabel { white-space: nowrap; font-variant-numeric: tabular-nums; }
        #pages { padding: 12px; overflow-x: auto; }
        .page { position: relative; margin: 0 auto 12px; background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .4); }
        .page canvas { display: block; width: 100%; height: 100%; }
        #status { padding: 64px 16px; text-align: center; font-size: 14px; line-height: 1.6; }
        #printArea { display: none; }
        @media (max-width: 600px) {
            .bar { flex-wrap: wrap; }
            .name { flex-basis: 100%; }
        }
        @media print {
            @page { margin: 0; }
            body { background: #fff; }
            .bar, #pages, #status { display: none !important; }
            #printArea { display: block; }
            #printArea img { display: block; width: 100%; max-height: 100vh; object-fit: contain; break-after: page; }
            #printArea img:last-child { break-after: auto; }
        }
    </style>
</head>

<body>
    <div class="bar">
        <span class="name" title="{{ $fileName }}">{{ $fileName }}</span>
        <span id="pageLabel"></span>
        <button type="button" id="zoomOut" title="Zoom out" disabled>&minus;</button>
        <span id="zoomLabel">100%</span>
        <button type="button" id="zoomIn" title="Zoom in" disabled>+</button>
        <button type="button" id="download" disabled>Download</button>
        <button type="button" id="print" disabled>Print</button>
        <a href="{{ $src }}" rel="noreferrer">Open original</a>
    </div>

    <div id="status">Loading document&hellip;</div>
    <div id="pages"></div>
    <div id="printArea"></div>

    <script type="module">
        // "legacy" build so older office browsers can still run it.
        const PDFJS = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.10.38';
        const fileUrl = @json(route('pdfviewer.file') . '?src=' . rawurlencode($src));
        const fileName = @json($fileName);

        const $ = (id) => document.getElementById(id);
        const pagesEl = $('pages');
        const statusEl = $('status');

        let pdf = null;
        let zoom = 1;
        let observer = null;

        const fail = (message) => {
            statusEl.hidden = false;
            statusEl.textContent = message;
        };

        async function load() {
            let pdfjs;
            try {
                pdfjs = await import(PDFJS + '/legacy/build/pdf.min.mjs');
                pdfjs.GlobalWorkerOptions.workerSrc = PDFJS + '/legacy/build/pdf.worker.min.mjs';
            } catch (e) {
                return fail('The PDF viewer could not load. Check the internet connection, or use "Open original".');
            }

            const response = await fetch(fileUrl, { headers: { Accept: 'application/json' } });

            if (response.status === 410) return fail('This link has expired. Close this tab and open the file again from the document.');
            if (response.status === 403) {
                const info = await response.json().catch(() => ({}));
                return fail('Storage refused this link (' + (info.code || 'no access') + '). Reload the document page and open the file again; if it still fails, tell IT this code.');
            }
            if (response.status === 401) return fail('Your session has ended. Sign in again, then reopen the file.');
            if (response.status === 404) return fail('The file was not found in storage.');
            if (!response.ok) return fail('The file could not be downloaded (error ' + response.status + ').');

            const data = await response.arrayBuffer();

            try {
                pdf = await pdfjs.getDocument({
                    data,
                    // Uploaded files are untrusted: never let a font run code.
                    isEvalSupported: false,
                    cMapUrl: PDFJS + '/cmaps/',
                    cMapPacked: true,
                    standardFontDataUrl: PDFJS + '/standard_fonts/',
                }).promise;
            } catch (e) {
                return fail(e.name === 'PasswordException'
                    ? 'This PDF is password protected. Use "Open original" and enter the password there.'
                    : 'This file is damaged or is not a real PDF. Please upload it again.');
            }

            await layout();
            statusEl.hidden = true;
            ['zoomOut', 'zoomIn', 'download', 'print'].forEach((id) => $(id).disabled = false);
        }

        // One placeholder per page; a page is drawn only while it is near the screen,
        // so long scanned documents do not exhaust the browser's memory.
        async function layout() {
            observer?.disconnect();
            observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
                entry.isIntersecting ? draw(entry.target) : clear(entry.target);
                if (entry.isIntersecting) updatePageLabel();
            }), { rootMargin: '800px 0px' });

            const first = await pdf.getPage(1);
            const base = first.getViewport({ scale: 1 });
            // Fit the width of the window, but don't blow a page up beyond a comfortable size.
            const fit = Math.min(pagesEl.clientWidth - 24, 1000) / base.width;

            const boxes = [];
            for (let n = 1; n <= pdf.numPages; n++) {
                const box = document.createElement('div');
                box.className = 'page';
                box.dataset.page = n;
                box.dataset.scale = fit * zoom;
                box.style.width = base.width * fit * zoom + 'px';
                box.style.height = base.height * fit * zoom + 'px';
                boxes.push(box);
            }
            pagesEl.replaceChildren(...boxes);
            boxes.forEach((box) => observer.observe(box));

            $('zoomLabel').textContent = Math.round(zoom * 100) + '%';
            updatePageLabel();
        }

        async function draw(box) {
            if (box.firstChild) return;

            const canvas = document.createElement('canvas');
            box.appendChild(canvas);

            const page = await pdf.getPage(Number(box.dataset.page));
            if (!canvas.isConnected) return;

            const viewport = page.getViewport({ scale: Number(box.dataset.scale) });
            const ratio = Math.min(window.devicePixelRatio || 1, 2);

            box.style.width = viewport.width + 'px';
            box.style.height = viewport.height + 'px';
            canvas.width = Math.floor(viewport.width * ratio);
            canvas.height = Math.floor(viewport.height * ratio);

            await page.render({
                canvasContext: canvas.getContext('2d'),
                viewport,
                transform: [ratio, 0, 0, ratio, 0, 0],
            }).promise;
        }

        function clear(box) {
            box.replaceChildren();
        }

        function updatePageLabel() {
            const middle = window.innerHeight / 2;
            const current = [...pagesEl.children].find((box) => box.getBoundingClientRect().bottom >= middle)
                || pagesEl.lastElementChild;
            if (current) $('pageLabel').textContent = current.dataset.page + ' / ' + pdf.numPages;
        }

        async function setZoom(next) {
            const progress = window.scrollY / document.documentElement.scrollHeight;
            zoom = Math.min(3, Math.max(0.5, next));
            await layout();
            window.scrollTo(0, progress * document.documentElement.scrollHeight);
        }

        async function download() {
            const url = URL.createObjectURL(new Blob([await pdf.getData()], { type: 'application/pdf' }));
            const link = document.createElement('a');
            link.href = url;
            link.download = fileName;
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 60000);
        }

        async function print() {
            const button = $('print');
            button.disabled = true;

            try {
                const images = [];
                for (let n = 1; n <= pdf.numPages; n++) {
                    button.textContent = 'Preparing ' + n + ' / ' + pdf.numPages;

                    const page = await pdf.getPage(n);
                    const viewport = page.getViewport({ scale: 2 });
                    const canvas = document.createElement('canvas');
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;
                    await page.render({ canvasContext: canvas.getContext('2d'), viewport, intent: 'print' }).promise;

                    const image = new Image();
                    image.src = canvas.toDataURL('image/jpeg', 0.92);
                    await image.decode();
                    images.push(image);
                }
                $('printArea').replaceChildren(...images);
                window.print();
            } finally {
                button.textContent = 'Print';
                button.disabled = false;
            }
        }

        // Ctrl+wheel, trackpad pinch (arrives as Ctrl+wheel) and Ctrl +/-/0 would zoom the whole browser tab, and the
        // browser keeps that zoom for the entire site. Zoom only the document instead.
        window.addEventListener('wheel', (e) => {
            if (!e.ctrlKey && !e.metaKey) return;
            e.preventDefault();
            if (pdf) setZoom(zoom + (e.deltaY < 0 ? 0.1 : -0.1));
        }, { passive: false });
        window.addEventListener('keydown', (e) => {
            if (!(e.ctrlKey || e.metaKey)) return;
            if (['+', '=', '-', '_', '0'].includes(e.key)) {
                e.preventDefault();
                if (pdf) setZoom(e.key === '0' ? 1 : zoom + (e.key === '-' || e.key === '_' ? -0.25 : 0.25));
            }
        });
        ['gesturestart', 'gesturechange', 'gestureend'].forEach((t) => document.addEventListener(t, (e) => e.preventDefault()));

        $('zoomIn').addEventListener('click', () => setZoom(zoom + 0.25));
        $('zoomOut').addEventListener('click', () => setZoom(zoom - 0.25));
        $('download').addEventListener('click', download);
        $('print').addEventListener('click', print);
        window.addEventListener('afterprint', () => $('printArea').replaceChildren());
        window.addEventListener('scroll', () => pdf && updatePageLabel(), { passive: true });

        load().catch(() => fail('Something went wrong while opening the file. Try again, or use "Open original".'));
    </script>
</body>

</html>
