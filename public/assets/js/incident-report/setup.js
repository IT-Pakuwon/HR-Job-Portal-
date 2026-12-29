// Incident Report Setup page (Jenis Kejadian categories) - same pattern as the ticket setup page.
const tirCfg = window.tirSetup;
let tableCategory;

function toggleModal(modalId, show = true) {
    const modal = $(modalId);

    if (show) {
        modal.removeClass('hidden').addClass('flex');
    } else {
        modal.removeClass('flex').addClass('hidden');
        const form = modal.find('form');
        if (form.length) form[0].reset();
    }
}

function showLoading(title = 'Processing...') {
    Swal.fire({ title, allowOutsideClick: false, didOpen: () => Swal.showLoading() });
}

function showSuccess(message) {
    Swal.fire({ icon: 'success', title: 'Success', text: message, timer: 1500, showConfirmButton: false });
}

function showError(message = 'Something went wrong') {
    Swal.fire({ icon: 'error', title: 'Error', text: message });
}

function errorText(xhr) {
    const errs = xhr.responseJSON?.errors;
    if (errs) return Object.values(errs)[0][0];
    return xhr.responseJSON?.message ?? 'Something went wrong';
}

function submitForm({ form, url, modal, loadingText = 'Processing...' }) {
    $.ajax({
        url,
        type: 'POST',
        data: form.serialize(),
        beforeSend: function () {
            form.find('button[type="submit"]').prop('disabled', true);
            showLoading(loadingText);
        },
        complete: function () {
            form.find('button[type="submit"]').prop('disabled', false);
        },
        success: function (response) {
            showSuccess(response.message);
            if (modal) toggleModal(modal, false);
            tableCategory.ajax.reload(null, false);
        },
        error: function (xhr) {
            showError(errorText(xhr));
        },
    });
}

function actionButton(editFn, deleteFn, key) {
    const safeKey = String(key).replace(/'/g, "\\'");

    return `
        <div class="flex items-center justify-end gap-2">
            <button onclick="${editFn}('${safeKey}')" class="rounded-lg bg-amber-500 px-3 py-1 text-xs text-white transition hover:bg-amber-600">Edit</button>
            <button onclick="${deleteFn}('${safeKey}')" class="rounded-lg bg-red-600 px-3 py-1 text-xs text-white transition hover:bg-red-700">Delete</button>
        </div>`;
}

$(document).ready(function () {
    tableCategory = $('#tableCategory').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        pageLength: 10,
        ajax: tirCfg.json,
        order: [[2, 'asc']],
        language: { search: '', searchPlaceholder: 'Search category...' },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, width: '5%' },
            { data: 'department_name', orderable: false, searchable: false, render: $.fn.dataTable.render.text() },
            { data: 'categoryid', name: 'categoryid', render: $.fn.dataTable.render.text() },
            { data: 'category_name', name: 'category_name', render: $.fn.dataTable.render.text() },
            { data: 'sub_categories', orderable: false, searchable: false, render: (v) => $('<div>').text((v || []).join(', ') || '-').html() },
            { data: 'status_badge', orderable: false, searchable: false },
            {
                data: null, orderable: false, searchable: false, className: 'text-right',
                render: (d, t, row) => actionButton('editCategory', 'deleteCategory', row.categoryid),
            },
        ],
    });

    $('#createCategoryForm').on('submit', function (e) {
        e.preventDefault();
        submitForm({ form: $(this), url: tirCfg.store, modal: '#createCategoryModal', loadingText: 'Saving category...' });
    });

    $('#editCategoryForm').on('submit', function (e) {
        e.preventDefault();
        submitForm({
            form: $(this),
            url: `${tirCfg.update}/${encodeURIComponent($('#edit_categoryid_old').val())}`,
            modal: '#editCategoryModal',
            loadingText: 'Updating category...',
        });
    });
});

function editCategory(categoryid) {
    const row = tableCategory.rows().data().toArray().find(x => x.categoryid == categoryid);
    if (!row) return;

    $('#edit_categoryid_old').val(row.categoryid);
    $('#edit_categoryid').val(row.categoryid);
    $('#edit_department').val(row.groups || '');
    $('#edit_category_name').val(row.category_name);
    $('#edit_status').val(row.status);
    $('#edit_sub_categories').val((row.sub_categories || []).join('\n'));

    toggleModal('#editCategoryModal', true);
}

function deleteCategory(categoryid) {
    Swal.fire({
        title: 'Delete Category?',
        text: 'This category will be deleted. A category already used by reports cannot be deleted - set it to Inactive instead.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Yes, Delete',
    }).then((result) => {
        if (!result.isConfirmed) return;

        $.ajax({
            url: `${tirCfg.destroy}/${encodeURIComponent(categoryid)}`,
            type: 'DELETE',
            data: { _token: tirCfg.csrf },
            success: function (response) {
                showSuccess(response.message);
                tableCategory.ajax.reload(null, false);
            },
            error: function (xhr) {
                showError(errorText(xhr));
            },
        });
    });
}
