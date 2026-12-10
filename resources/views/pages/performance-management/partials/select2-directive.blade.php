{{-- x-s2: turn a native <select> (with or without x-model) into the app's Select2 skin (same as the SPP forms). --}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.directive('s2', (el, {}, { effect, cleanup }) => {
            if (!window.jQuery || !jQuery.fn.select2) return;
            const $el = jQuery(el);
            $el.parent().addClass('sf-field');
            $el.select2({ width: 'resolve', minimumResultsForSearch: 8, dropdownCssClass: 'sf-s2-dropdown' });
            $el.on('select2:select', () => el.dispatchEvent(new Event('change', { bubbles: true })));
            // keep the Select2 display in step when Alpine changes the value from code
            effect(() => {
                if (el._x_model) el._x_model.get();
                Alpine.nextTick(() => $el.trigger('change.select2'));
            });
            cleanup(() => { if ($el.data('select2')) $el.select2('destroy'); });
        });
    });
</script>
