{{-- Sends links to stored PDFs to the in-app viewer (/pdf-viewer) instead of the browser's own PDF viewer,
     for every page on this layout. Covers normal links and window.open(); previews inside an iframe/object
     and links with a "download" attribute are left alone. Allowed addresses: config/pdf_viewer.php. --}}
<script>
    (function () {
        var sources = {!! json_encode(config('pdf_viewer.sources', []), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!};
        var viewer = '{{ route('pdfviewer.show') }}';

        function viewerUrl(url) {
            if (!url) return null;

            var full;
            try { full = new URL(url, window.location.href); } catch (e) { return null; }

            if (!full.pathname.toLowerCase().endsWith('.pdf')) return null;
            if (!sources.some(function (source) { return full.href.indexOf(source) === 0; })) return null;

            return viewer + '?src=' + encodeURIComponent(full.href);
        }

        // Swap the address just before the browser follows it, so Ctrl+click, middle click and
        // "Open link in new tab" keep working. Capture phase: some modals stop the event from bubbling.
        function rewrite(event) {
            var link = event.target.closest && event.target.closest('a[href]');
            if (!link || link.hasAttribute('download')) return;

            var target = viewerUrl(link.getAttribute('href'));
            if (target) link.setAttribute('href', target);
        }

        ['click', 'auxclick', 'contextmenu'].forEach(function (type) {
            document.addEventListener(type, rewrite, true);
        });

        var nativeOpen = window.open;
        window.open = function (url) {
            var args = Array.prototype.slice.call(arguments);
            var target = viewerUrl(url ? String(url) : '');
            if (target) args[0] = target;
            return nativeOpen.apply(window, args);
        };
    })();
</script>
