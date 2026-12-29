// Incident Report Log - date / time pickers (flatpickr) and styled selects (Select2),
// the same libraries the rest of the app already loads in the layout.
const tirPick = (function () {
    const fpOn = typeof flatpickr === 'function';
    const s2On = !!($.fn && $.fn.select2);

    const datePicker = (el, extra = {}) => {
        if (!el || !fpOn) return null;
        el.classList.add('tir-date');
        el.placeholder = 'Select date';
        return flatpickr(el, Object.assign({
            dateFormat: 'Y-m-d',          // value sent to the server
            altInput: true,               // what the user sees
            altFormat: 'd M Y',
            altInputClass: el.className,  // keep the field's own look
            allowInput: true,
            disableMobile: true,
        }, extra));
    };

    const timePicker = (el) => {
        if (!el || !fpOn) return null;
        el.classList.add('tir-time');
        el.placeholder = 'HH:MM';
        return flatpickr(el, {
            enableTime: true, noCalendar: true,
            dateFormat: 'H:i', time_24hr: true,
            minuteIncrement: 1, allowInput: true, disableMobile: true,
        });
    };

    const select = (el, placeholder, parent) => {
        if (!el || !s2On) return;
        $(el).select2({
            width: '100%',
            placeholder,
            allowClear: false,
            minimumResultsForSearch: 6,
            dropdownParent: parent ? $(parent) : undefined,
            dropdownCssClass: 'sf-s2-dropdown',
        });
    };

    const api = {
        date: datePicker($q('[name="incident_date"]')),
        incidentTime: timePicker($q('[name="incident_time"]')),
        reportTime: timePicker($q('[name="report_time"]')),
        from: datePicker($q('#f_from')),
        to: datePicker($q('#f_to')),

        // empty every picker (used when the form opens)
        reset() {
            [api.date, api.incidentTime, api.reportTime].forEach(p => p && p.clear());
        },
        // push the values already written into the real inputs (edit mode) into the pickers
        sync() {
            [[api.date, 'incident_date'], [api.incidentTime, 'incident_time'], [api.reportTime, 'report_time']].forEach(([p, name]) => {
                const v = form.elements[name].value;
                if (p) v ? p.setDate(v, false) : p.clear();
            });
        },
        refreshSelects() { $('#fm_site, #fm_type, #fm_cat, #fm_sub').trigger('change.select2'); },
    };

    select($q('#fm_site'), 'Select Site', '#tirFormModal');
    select($q('#fm_type'), 'Select Type', '#tirFormModal');
    select($q('#fm_cat'), 'Select Jenis Kejadian', '#tirFormModal');
    select($q('#fm_sub'), 'Select Sub Category', '#tirFormModal');
    select($q('#f_dept'), 'All Department');

    // "Now" shortcuts next to the time fields
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-now]'); if (!b) return;
        const p = b.dataset.now === 'report_time' ? api.reportTime : api.incidentTime;
        if (p) p.setDate(new Date(), true);
    });

    return api;
})();
