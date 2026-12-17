            /* =========================================================
             * EMAIL BLAST to tenant correspondents
             * ========================================================= */
            const blastUrl = (path = '') => "{{ route('tenancy.master.email-blasts.index') }}" + path;
            // sent as JSON: a long list of picked tenants would exceed PHP's form field limit
            const blastPost = (path, data = {}) => $.ajax({ url: blastUrl(path), type: 'POST', data: JSON.stringify(data), contentType: 'application/json', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } });
            const blastFail = (xhr, fallback) => toastError(xhr.responseJSON?.message || fallback);

            // rows: one per correspondent; picked/chosen: tenant and type ids;
            // added/removed: To addresses changed by hand; cc: copy addresses
            let blast = { rows: [], types: [], activeTenants: 0, picked: new Set(), chosen: new Set(), added: new Set(), removed: new Set(), cc: new Set(), ready: false };
            let blastRunning = false, blastStop = false;

            const blastEditor = new Quill('#blastEditor', {
                theme: 'snow',
                placeholder: 'Write your message...',
                modules: { toolbar: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'clean']] },
            });

            function blastView(view) {
                $('#blastModal .blastView').addClass('hidden').filter(`[data-view="${view}"]`).removeClass('hidden');
                $('#blastModal .blastComposeOnly').toggle(view === 'compose');
                $('#blastModal .itm-foot .tsModalClose').text(view === 'compose' ? 'Cancel' : 'Close');
                $('.blastTab').each(function() {
                    let on = $(this).data('view') === view;
                    $(this).toggleClass('bg-white text-blue-600 shadow-sm dark:bg-white/10', on).toggleClass('text-gray-500', !on);
                });
            }

            const blastScope = () => $('input[name="blastScope"]:checked').val();
            // correspondents of the chosen types, and of those the ones that will actually get it
            const blastOfType = () => blast.rows.filter(r => blast.chosen.has(r.categoryid));
            const blastTargets = () => blastOfType().filter(r => blastScope() === 'all' || blast.picked.has(r.tenantid));
            const blastEmails = rows => [...new Set(rows.map(r => String(r.email).trim().toLowerCase()))];
            const blastValid = email => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            // the To field: what the selection gives, minus the removed ones, plus the typed ones
            const blastTo = () => [...new Set([...blastEmails(blastTargets()).filter(e => !blast.removed.has(e)), ...blast.added])];

            function blastRenderChips(field, emails) {
                $(`#blastModal .blast-box[data-field="${field}"] .blastChips`).html(emails.map(email => `
                    <span class="inline-flex max-w-full items-center gap-1.5 rounded-md border border-blue-200 bg-blue-50 py-0.5 pl-2 pr-1 text-[0.8125rem] text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                        <span class="min-w-0 truncate">${tntText(email)}</span>
                        <button type="button" class="blastChipRemove inline-flex h-4 w-4 shrink-0 items-center justify-center rounded text-[0.625rem] opacity-60 hover:bg-red-500 hover:text-white hover:opacity-100" data-email="${tntText(email).replace(/"/g, '&quot;')}" aria-label="Remove ${tntText(email).replace(/"/g, '&quot;')}"><i class="fas fa-times"></i></button>
                    </span>`).join(''));
            }

            // moves what is typed or pasted into chips; text that is no address stays in the entry
            function blastCommit(entry) {
                let $entry = $(entry), field = $entry.closest('.blast-box').data('field');
                let parts = $entry.val().split(/[\s,;<>]+/).filter(Boolean).map(p => p.toLowerCase());
                if (!parts.length) return;
                let selected = new Set(blastEmails(blastTargets()));
                parts.filter(blastValid).forEach(email => {
                    if (field === 'cc') return blast.cc.add(email);
                    blast.removed.delete(email);
                    if (!selected.has(email)) blast.added.add(email);
                });
                let wrong = parts.filter(p => !blastValid(p));
                $entry.val(wrong.join(' '));
                blastRenderSummary();
                if (wrong.length) toastError(`Not an email address: ${wrong.join(', ')}`);
            }

            // the tick drawn for a hidden checkbox; its label carries "group"
            const blastTick = '<span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-gray-300 bg-white text-[0.625rem] text-transparent transition group-has-checked:border-blue-600 group-has-checked:bg-blue-600 group-has-checked:text-white group-has-focus-visible:ring-2 group-has-focus-visible:ring-blue-300 dark:border-white/20 dark:bg-white/5 dark:group-has-checked:border-blue-600 dark:group-has-checked:bg-blue-600"><i class="fas fa-check"></i></span>';
            const blastContacts = n => `${n.toLocaleString('en-US')} contact${n === 1 ? '' : 's'}`;

            function blastRenderTypes() {
                let option = (value, icon, label, hint, checked) => `
                    <label class="group relative flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 transition hover:border-blue-300 hover:shadow-sm has-checked:border-blue-500 has-checked:bg-blue-50 dark:border-white/10 dark:bg-transparent dark:hover:border-blue-500/50 dark:has-checked:border-blue-500/60 dark:has-checked:bg-blue-500/10">
                        <input type="checkbox" class="sr-only" value="${value}" ${checked ? 'checked' : ''}>
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-sm text-gray-400 transition group-has-checked:bg-blue-600 group-has-checked:text-white dark:bg-white/5 dark:group-has-checked:bg-blue-600"><i class="fas ${icon}"></i></span>
                        <span class="min-w-0 flex-1">
                            <span class="block break-words text-sm font-semibold text-gray-800 dark:text-gray-100">${label}</span>
                            <span class="block text-xs text-gray-400">${hint}</span>
                        </span>
                        ${blastTick}
                    </label>`;
                let icon = name => /^PIC$/i.test(name) ? 'fa-user-check' : (/lessee|penyewa|manager|operational/i.test(name) ? 'fa-user-tie' : (/market/i.test(name) ? 'fa-bullhorn' : 'fa-user'));
                $('#blastTypes').html(
                    option('all', 'fa-users', 'All contacts', `${blast.chosen.size} of ${blast.types.length} types selected · ${blastContacts(blast.rows.length)}`, blast.chosen.size === blast.types.length)
                    + '<div class="my-1 border-t border-dashed border-gray-200 dark:border-white/10"></div>'
                    + blast.types.map(t => option(t.id, icon(t.name), tntText(t.name), blastContacts(blast.rows.filter(r => r.categoryid === t.id).length), blast.chosen.has(t.id))).join(''));
            }

            // tenants that have a correspondent of a chosen type
            function blastRenderTenants() {
                let tenants = new Map();
                blastOfType().forEach(r => {
                    let t = tenants.get(r.tenantid) || { id: r.tenantid, name: r.storename, place: [r.floorname, r.unit].filter(Boolean).join(' · '), count: 0 };
                    t.count++;
                    tenants.set(r.tenantid, t);
                });
                let term = $('#blastSearch').val().trim().toLowerCase();
                let shown = [...tenants.values()].filter(t => !term || `${t.name} ${t.place}`.toLowerCase().includes(term));

                $('#blastTenants').html(shown.length ? shown.map(t => `
                    <label class="group relative flex cursor-pointer items-center gap-3 px-3 py-2.5 transition hover:bg-gray-50 has-checked:bg-blue-50 dark:hover:bg-white/5 dark:has-checked:bg-blue-500/10">
                        <input type="checkbox" class="sr-only" value="${t.id}" ${blast.picked.has(t.id) ? 'checked' : ''}>
                        ${blastTick}
                        <span class="min-w-0 flex-1">
                            <span class="block break-words text-sm font-semibold text-gray-800 dark:text-gray-100">${tntText(t.name)}</span>
                            <span class="block text-xs text-gray-400">${tntText(t.place)}</span>
                        </span>
                        <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[0.6875rem] font-medium text-gray-500 dark:bg-white/10 dark:text-gray-300">${blastContacts(t.count)}</span>
                    </label>`).join('') : '<p class="px-3 py-6 text-center text-sm text-gray-400"><i class="fas fa-store-slash mb-2 block text-lg"></i>No tenant with a matching correspondent.</p>');
            }

            // the To and CC chips with the counts under them
            function blastRenderSummary() {
                let rows = blastTargets(), to = blastTo();
                let tenants = new Set(rows.map(r => r.tenantid)).size;
                let wanted = blastScope() === 'all' ? blast.activeTenants : blast.picked.size;
                let without = blast.ready ? Math.max(wanted - tenants, 0) : 0;
                let plural = (n, one, many) => `${n.toLocaleString('en-US')} ${n === 1 ? one : many}`;

                $('#blastPicked').text(`${blast.picked.size.toLocaleString('en-US')} picked`);
                $('#blastAllHint').text(blast.ready ? `${plural(blast.activeTenants, 'active tenant', 'active tenants')}` : 'Loading...');
                $('#blastSendBtn, #blastTestBtn').prop('disabled', !blast.ready);
                $('#blastReset').toggleClass('hidden', !blast.added.size && !blast.removed.size);
                blastRenderChips('to', to);
                blastRenderChips('cc', [...blast.cc]);
                $('#blastSummary').html(`${plural(to.length, 'address', 'addresses')} · selection covers ${plural(tenants, 'tenant', 'tenants')}${blast.added.size ? ` · ${blast.added.size} added by hand` : ''}
                    ${without ? `<span class="mt-1 block text-amber-600 dark:text-amber-400"><i class="fas fa-triangle-exclamation mr-1"></i>${plural(without, `${blastScope() === 'all' ? 'active' : 'picked'} tenant has`, `${blastScope() === 'all' ? 'active' : 'picked'} tenants have`)} no matching correspondent.</span>` : ''}`);
            }

            function blastRefresh() {
                blastRenderTenants();
                blastRenderSummary();
            }

            // reloaded every time the popup opens; the message being written is kept
            function blastLoad() {
                blast.ready = false;
                blastRenderSummary();
                $.get(blastUrl('/recipients'), function(res) {
                    let first = !blast.types.length;
                    blast.rows = res.data || [];
                    blast.types = res.types || [];
                    blast.activeTenants = res.active_tenants;
                    if (first) blast.chosen = new Set(blast.types.map(t => t.id));
                    blast.ready = true;
                    // the sender defaults to the signed-in user and can be changed; a sender being edited is kept
                    let sender = res.sender || {};
                    if (!$('#blastFromName').val()) $('#blastFromName').val(sender.name || '');
                    if (!$('#blastFromEmail').val()) $('#blastFromEmail').val(sender.address || '');
                    $('#blastReply').text(`Defaults to you. Recipients see this sender and replies go to it. The address must end with @${(res.from_domains || []).join(' or @')}.`);
                    blastRenderTypes();
                    blastRefresh();
                }).fail(xhr => blastFail(xhr, 'Failed to load the correspondents'));
            }

            $('#blastBtn').click(function() {
                tsOpenModal('blastModal');
                if (blastRunning) return blastView('progress');
                blastView('compose');
                blastLoad();
            });

            $('#blastTypes').on('change', 'input', function() {
                if (this.value === 'all') {
                    blast.chosen = new Set(this.checked ? blast.types.map(t => t.id) : []);
                } else {
                    this.checked ? blast.chosen.add(Number(this.value)) : blast.chosen.delete(Number(this.value));
                }
                blastRenderTypes();
                blastRefresh();
            });
            $('input[name="blastScope"]').on('change', function() {
                $('#blastPicker').toggleClass('hidden', blastScope() !== 'selected');
                blastRenderSummary();
            });
            $('#blastSearch').on('input', blastRenderTenants);
            $('#blastTenants').on('change', 'input', function() {
                this.checked ? blast.picked.add(this.value) : blast.picked.delete(this.value);
                blastRenderSummary();
            });
            $('#blastPickShown').click(function() {
                $('#blastTenants input').each(function() { blast.picked.add(this.value); });
                blastRefresh();
            });
            $('#blastPickNone').click(function() {
                blast.picked.clear();
                blastRefresh();
            });

            $('#blastModal .blast-box').on('click', function(e) { if (e.target === this) $(this).find('.blast-entry').trigger('focus'); });
            $('#blastModal .blast-entry')
                .on('keydown', function(e) {
                    if (['Enter', ',', ';'].includes(e.key)) {
                        e.preventDefault();
                        blastCommit(this);
                    }
                })
                .on('paste', function() { setTimeout(() => blastCommit(this), 0); })
                .on('blur', function() { blastCommit(this); });
            $('#blastModal').on('click', '.blastChipRemove', function() {
                let email = String($(this).data('email'));
                if ($(this).closest('.blast-box').data('field') === 'cc') {
                    blast.cc.delete(email);
                } else {
                    blast.added.delete(email);
                    blast.removed.add(email);
                }
                blastRenderSummary();
            });
            $('#blastReset').click(function() {
                blast.added.clear();
                blast.removed.clear();
                blastRenderSummary();
            });

            const blastFromStore = 'tenantBlastFrom';
            function blastSavedFrom() {
                try { return JSON.parse(localStorage.getItem(blastFromStore)) || {}; } catch (e) { return {}; }
            }
            $('#blastFromName, #blastFromEmail').on('change', function() {
                try { localStorage.setItem(blastFromStore, JSON.stringify({ name: $('#blastFromName').val().trim(), email: $('#blastFromEmail').val().trim() })); } catch (e) {}
            });

            // sender, subject and HTML body, or null (with a message) when one is missing
            function blastMessage() {
                let from_name = $('#blastFromName').val().trim(), from_email = $('#blastFromEmail').val().trim();
                if (!from_name) return toastError('Please fill the From name'), null;
                if (!blastValid(from_email)) return toastError('Please fill a valid From email'), null;
                let subject = $('#blastSubject').val().trim();
                if (!subject) return toastError('Please write a subject'), null;
                if (!blastEditor.getText().trim()) return toastError('Please write the message'), null;
                // this editor version writes every space as &nbsp;
                return { from_name, from_email, subject, body: blastEditor.getSemanticHTML().replace(/&nbsp;/g, ' ') };
            }

            $('#blastTestBtn').click(function() {
                let message = blastMessage();
                if (!message) return;
                showLoading();
                blastPost('/test', message).done(function(res) {
                    hideLoading();
                    toastSuccess(`Test sent to ${res.email}`);
                }).fail(function(xhr) {
                    hideLoading();
                    blastFail(xhr, 'The test email could not be sent');
                });
            });

            function blastShowProgress(p, state) {
                let done = p.sent + p.failed;
                $('#blastState').text(state);
                $('#blastBar').css('width', `${p.total ? Math.round(done / p.total * 100) : 0}%`);
                $('#blastCounts').text(`${p.sent} sent · ${p.failed} failed · ${p.pending} waiting · ${p.total} in total`);
                $('#blastErrors').html((p.errors || []).map(e => `<li class="break-all"><strong>${tntText(e.email)}</strong>: ${tntText(e.error)}</li>`).join(''));
            }

            // sends batch after batch until nothing waits or the popup is closed
            function blastRun(progress) {
                blastRunning = true;
                blastStop = false;
                blastView('progress');
                $('#blastContinue').addClass('hidden');
                blastShowProgress(progress, 'Sending... keep this window open');
                let last = progress;

                const end = state => {
                    blastRunning = false;
                    blastShowProgress(last, state);
                    if (last.pending || last.failed) {
                        $('#blastContinue').removeClass('hidden').text(last.pending ? 'Continue sending' : 'Retry failed')
                            .data({ id: last.id, retry: !last.pending });
                    }
                };
                const step = () => {
                    if (blastStop) return end('Paused');
                    blastPost(`/${last.id}/send`).done(function(p) {
                        last = p;
                        if (p.pending > 0) {
                            blastShowProgress(p, 'Sending... keep this window open');
                            return step();
                        }
                        end(p.failed ? 'Finished with failures' : 'All emails sent');
                    }).fail(function(xhr) {
                        end('Stopped');
                        blastFail(xhr, 'Sending stopped');
                    });
                };
                step();
            }

            // carry on with a stored blast, putting the failed addresses back first when asked
            function blastResume(id, retry) {
                if (blastRunning) return;
                const start = () => blastRun({ id, total: 0, sent: 0, failed: 0, pending: 0 });
                if (!retry) return start();
                Swal.fire({ icon: 'question', title: 'Retry failed addresses?', text: 'An interrupted address may already have received it.', showCancelButton: true, confirmButtonText: 'Retry' })
                    .then(function(result) {
                        if (result.isConfirmed) blastPost(`/${id}/retry`).done(blastRun).fail(xhr => blastFail(xhr, 'Failed to retry'));
                    });
            }
            $('#blastContinue').click(function() { blastResume($(this).data('id'), $(this).data('retry')); });
            $('#blastSent').on('click', 'button', function() { blastResume($(this).data('id'), $(this).data('retry') === 1); });

            $('#blastSendBtn').click(function() {
                if (blastRunning) return;
                let message = blastMessage();
                if (!message) return;
                if ($('#blastModal .blast-entry').toArray().some(entry => entry.value.trim())) return toastError('Check the address still typed in To or CC');
                let rows = blastTargets(), count = blastTo().length;
                if (!count) return toastError('Add at least one To address');

                Swal.fire({
                    icon: 'warning',
                    title: `Send to ${count.toLocaleString('en-US')} address${count === 1 ? '' : 'es'}${blast.cc.size ? ` + ${blast.cc.size} CC` : ''}?`,
                    text: 'Emails that have been sent cannot be recalled.',
                    showCancelButton: true,
                    confirmButtonText: 'Send now',
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    showLoading();
                    blastPost('', {
                        ...message,
                        scope: blastScope(),
                        tenantids: blastScope() === 'selected' ? [...new Set(rows.map(r => r.tenantid))] : [],
                        typeids: [...blast.chosen],
                        excluded: [...blast.removed],
                        extra: [...blast.added],
                        cc: [...blast.cc],
                    }).done(function(progress) {
                        hideLoading();
                        // the stored blast owns the message and its addresses now
                        $('#blastSubject').val('');
                        blastEditor.setText('');
                        [blast.added, blast.removed, blast.cc].forEach(set => set.clear());
                        blastRun(progress);
                    }).fail(function(xhr) {
                        hideLoading();
                        blastFail(xhr, 'Failed to prepare the email blast');
                    });
                });
            });

            function blastLoadSent() {
                $('#blastSent').html(historyMessage('Loading...', 'text-gray-400'));
                $.get(blastUrl(), function(res) {
                    let button = (b, label, retry) => `<button type="button" class="itm-btn" data-id="${b.id}" data-retry="${retry}">${label}</button>`;
                    $('#blastSent').html((res.data || []).length ? res.data.map(b => `
                        <div class="itm-card flex flex-wrap items-center justify-between gap-3 border bg-white p-4 dark:bg-white/[0.02]">
                            <div class="min-w-0 flex-1">
                                <p class="break-words text-sm font-bold text-gray-800 dark:text-gray-100">${tntText(b.subject)}</p>
                                ${b.from_email ? `<p class="mt-0.5 break-all text-xs text-gray-500 dark:text-gray-300">From ${tntText(b.from_name)} &lt;${tntText(b.from_email)}&gt;</p>` : ''}
                                <p class="mt-0.5 text-xs text-gray-400">${tntText(b.created_user)} · ${tntText(b.created_datetime)} · ${b.types ? `${b.scope === 'ALL' ? 'All tenants' : 'Picked tenants'} · ${tntText(b.types)}` : 'Typed addresses only'}</p>
                                ${b.body ? `<details class="mt-2 text-xs"><summary class="cursor-pointer font-semibold text-gray-600 dark:text-gray-300">View message</summary><div class="mt-2 max-h-64 overflow-y-auto break-words rounded-lg border bg-gray-50 p-3 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-200">${b.body}</div></details>` : ''}
                                <div class="mt-2 flex flex-wrap gap-2">
                                    ${window.listBadge('green', `${Number(b.sent)} of ${Number(b.total)} sent`)}
                                    ${Number(b.failed) ? window.listBadge('red', `${Number(b.failed)} failed`) : ''}
                                    ${Number(b.pending) ? window.listBadge('yellow', `${Number(b.pending)} waiting`) : ''}
                                </div>
                            </div>
                            ${Number(b.pending) ? button(b, 'Continue sending', 0) : (Number(b.failed) ? button(b, 'Retry failed', 1) : '')}
                        </div>`).join('') : historyMessage('No email blast sent yet.', 'text-gray-400'));
                }).fail(function(xhr) {
                    $('#blastSent').html(historyMessage('Failed to load.', 'text-red-500'));
                    console.error(xhr.responseText);
                });
            }

            $('.blastTab').click(function() {
                let view = $(this).data('view');
                if (blastRunning) return blastView('progress');
                blastView(view);
                view === 'sent' ? blastLoadSent() : blastLoad();
            });

            // closing the popup or leaving the page pauses; "Sent" continues it later
            $('#blastModal .tsModalClose').on('click', () => blastStop = true);
            $(window).on('beforeunload', function() { if (blastRunning) return true; });
