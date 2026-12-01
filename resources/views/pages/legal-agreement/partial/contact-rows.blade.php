{{-- Tenant contacts (PIC) editor: one card per contact, one of them primary. Filled and checked by
     assets/js/legal-agreement/contacts.js. Posts contacts[<key>][name|phone|email] + primary_contact.
     $contacts: starting rows. $primaryRequired: the primary needs name, phone and email (Follow Up). --}}
<div data-agr-contacts data-value="{{ json_encode($contacts ?? []) }}" @if ($primaryRequired ?? false) data-primary-required @endif>
    <div class="space-y-3" data-contact-rows></div>

    <template data-contact-template>
        <div data-contact-row class="rounded-lg border border-slate-200 bg-white p-3 dark:border-white/[0.08] dark:bg-white/[0.02]">
            <div class="mb-2 flex items-center justify-between gap-3">
                <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    <input type="radio" name="primary_contact" data-contact-primary class="h-4 w-4">
                    Primary contact
                </label>
                <button type="button" data-contact-remove title="Remove contact" aria-label="Remove contact"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 dark:border-red-900/50 dark:bg-red-900/20">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="agr-label">PIC Name <span data-contact-star class="text-red-500">*</span></label>
                    <input type="text" data-contact-field="name" maxlength="150" class="agr-input" placeholder="e.g. Budi Santoso">
                </div>
                <div>
                    <label class="agr-label">Phone Number <span data-contact-star class="text-red-500">*</span></label>
                    <input type="tel" inputmode="tel" data-contact-field="phone" maxlength="50" class="agr-input" placeholder="e.g. 0812 3456 7890">
                </div>
                <div>
                    <label class="agr-label">Email <span data-contact-star class="text-red-500">*</span></label>
                    <input type="email" data-contact-field="email" maxlength="255" class="agr-input" placeholder="name@company.com">
                </div>
            </div>
        </div>
    </template>

    <button type="button" data-contact-add
        class="mt-3 flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-dashed border-blue-300 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800/60 dark:text-blue-300 dark:hover:bg-blue-900/20">
        <i class="fa-solid fa-plus"></i> Add Contact
    </button>
    <p data-contact-error class="mt-1.5 hidden text-xs font-medium text-red-500"></p>
</div>
