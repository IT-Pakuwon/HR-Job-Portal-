// assets/js/legal-agreement/contacts.js
// Tenant contacts (PIC) editor, markup in pages/legal-agreement/partial/contact-rows.blade.php.
// Used by New Agreement's create / edit popup and Agreement FU's "Start Follow Up" popup.

const AgrContacts = (function () {
    const EMAIL_RE = /^[A-Za-z0-9._%+'-]+@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/;
    const MAX_ROWS = 20;
    let seq = 0;

    const esc = (s) => $('<div>').text(s ?? '').html();
    const rowsOf = ($box) => $box.find('[data-contact-row]');
    const field = ($row, name) => $row.find(`[data-contact-field="${name}"]`);
    const value = ($row, name) => String(field($row, name).val() ?? '').trim();

    function addRow($box, contact = {}) {
        const key = `c${++seq}`;
        const $row = $($box.find('template[data-contact-template]')[0].content.firstElementChild.cloneNode(true));

        $row.find('[data-contact-primary]').val(key).prop('checked', !!contact.primary);

        ['name', 'phone', 'email'].forEach((name) => {
            field($row, name).attr('name', `contacts[${key}][${name}]`).val(contact[name] ?? '');
        });

        $box.find('[data-contact-rows]').append($row);

        return $row;
    }

    // Exactly one primary, remove only when there is more than one row, and (Follow Up) the primary is required.
    function sync($box) {
        const $rows = rowsOf($box);

        if (!$rows.find('[data-contact-primary]:checked').length) {
            $rows.first().find('[data-contact-primary]').prop('checked', true);
        }

        const required = $box.is('[data-primary-required]');
        const locked = !!$box.data('locked');

        $rows.each(function () {
            const $row = $(this);
            const must = required && $row.find('[data-contact-primary]').is(':checked');

            $row.find('[data-contact-field]').prop('required', must).prop('readonly', locked).toggleClass('agr-locked', locked);
            $row.find('[data-contact-star]').toggle(must);
            // Locked by CSS, not disabled: a disabled radio would not be posted.
            $row.find('[data-contact-primary]').css('pointer-events', locked ? 'none' : '').attr('tabindex', locked ? -1 : null);
            $row.find('[data-contact-primary]').closest('label').css('pointer-events', locked ? 'none' : '');
            $row.find('[data-contact-remove]').toggle(!locked && $rows.length > 1);
        });

        $box.find('[data-contact-add]').toggle(!locked && $rows.length < MAX_ROWS);
    }

    function showError($box, message) {
        $box.find('[data-contact-error]').text(message || '').toggleClass('hidden', !message);
    }

    function fill($box, list) {
        if (!$box.length) return;

        $box.find('[data-contact-rows]').empty();
        (list && list.length ? list : [{ primary: true }]).forEach((contact) => addRow($box, contact));
        showError($box, '');
        sync($box);
    }

    // Starting rows come from the container's data-value.
    function init($box) {
        let list = [];

        try { list = JSON.parse($box.attr('data-value') || '[]'); } catch (e) { list = []; }

        fill($box, list);
    }

    function read($box) {
        return rowsOf($box).map(function () {
            const $row = $(this);

            return {
                name: value($row, 'name'),
                phone: value($row, 'phone'),
                email: value($row, 'email'),
                primary: $row.find('[data-contact-primary]').is(':checked'),
            };
        }).get();
    }

    function setLocked($box, locked) {
        if (!$box.length) return;

        $box.data('locked', locked);
        sync($box);
    }

    // Marks bad fields and returns the first problem's message, or null when the rows are fine.
    function validate($box) {
        let message = null;
        let $first = null;

        const fail = ($el, text) => {
            $el.addClass('agr-input-error');

            if (!message) { message = text; $first = $el; }
        };

        rowsOf($box).each(function () {
            const $row = $(this);
            const primary = $row.find('[data-contact-primary]').is(':checked');
            const name = value($row, 'name');
            const email = value($row, 'email');

            $row.find('[data-contact-field]').removeClass('agr-input-error');

            if ($box.is('[data-primary-required]') && primary) {
                ['name', 'phone', 'email'].forEach((key) => {
                    if (!value($row, key)) fail(field($row, key), "Fill in the primary contact's name, phone and email.");
                });
            }

            if (!primary && !name && (value($row, 'phone') || email)) {
                fail(field($row, 'name'), 'Every additional tenant contact needs a name.');
            }

            if (email && !EMAIL_RE.test(email)) {
                fail(field($row, 'email'), 'Please enter a valid email address, e.g. name@company.com.');
            }
        });

        showError($box, message);

        if ($first) $first.trigger('focus');

        return message;
    }

    // Read-only list for the Review steps (blank rows left out, primary first).
    function reviewHtml(list) {
        const rows = (list || [])
            .filter((c) => c.name || c.phone || c.email)
            .sort((a, b) => Number(b.primary) - Number(a.primary));

        if (!rows.length) return '<p class="text-sm text-slate-400">-</p>';

        return `<ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">${rows.map((c) => `
            <li class="py-2">
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">${esc(c.name) || '-'}
                    ${c.primary ? '<span class="ml-1 rounded-full bg-blue-100 px-2 py-0.5 text-[0.625rem] font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">Primary</span>' : ''}
                </p>
                <p class="break-words text-xs text-slate-500 dark:text-slate-400">${esc([c.phone, c.email].filter(Boolean).join(' · ')) || '-'}</p>
            </li>`).join('')}</ul>`;
    }

    $(document)
        .on('click', '[data-contact-add]', function () {
            const $box = $(this).closest('[data-agr-contacts]');
            const $row = addRow($box);

            sync($box);
            field($row, 'name').trigger('focus');
        })
        .on('click', '[data-contact-remove]', function () {
            const $box = $(this).closest('[data-agr-contacts]');

            $(this).closest('[data-contact-row]').remove();
            showError($box, '');
            sync($box);
        })
        .on('change', '[data-contact-primary]', function () {
            const $box = $(this).closest('[data-agr-contacts]');

            $box.find('[data-contact-field]').removeClass('agr-input-error');
            sync($box);
        })
        .on('input', '[data-contact-field]', function () {
            // Phone: digits and the usual separators only.
            if ($(this).data('contact-field') === 'phone') this.value = this.value.replace(/[^0-9+\-()\s]/g, '');

            $(this).removeClass('agr-input-error');
            showError($(this).closest('[data-agr-contacts]'), '');
        });

    return { init, fill, read, setLocked, validate, reviewHtml };
})();
