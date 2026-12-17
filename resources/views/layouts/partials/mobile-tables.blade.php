{{-- Phones: a table wider than its box, with nothing around it that scrolls, would be cut off.
     Let its box scroll sideways. The table is not moved, so Alpine / DataTables bindings stay as they are. --}}
<script>
    (function () {
        var phone = window.matchMedia('(max-width: 640px)'), queued = false;
        function scrolls(el) {
            for (; el && el !== document.body; el = el.parentElement) {
                var x = getComputedStyle(el).overflowX;
                if (x === 'auto' || x === 'scroll') return true;
            }
            return false;
        }
        function run() {
            queued = false;
            if (!phone.matches) return;
            document.querySelectorAll('table:not(.dt-cards):not(.ui-datepicker-calendar)').forEach(function (t) {
                var box = t.parentElement;
                if (!box || !box.clientWidth || box.tagName === 'TD' || t.closest('.fc, .flatpickr-calendar')) return;
                if (t.offsetWidth > box.clientWidth + 2 && !scrolls(box)) box.style.overflowX = 'auto';
            });
        }
        // waits a moment so the card view (dt-cards) is applied first
        function queue() { if (!queued) { queued = true; setTimeout(run, 200); } }
        document.addEventListener('DOMContentLoaded', function () {
            queue();
            new MutationObserver(queue).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style'] });
        });
        phone.addEventListener('change', queue);
    })();
</script>
