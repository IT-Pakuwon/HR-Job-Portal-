(function () {

    let activeTab = "waiting";

    let summaryRequest = null;
    let dataRequest = null;

    let countdown = window.dashRefreshSeconds || 20;
    let countdownTimer = null;
    let allDoctypeOptions = [];
    let isHovering = false;
    let refreshPending = false;

    let allRows = [];
    let currentPage = 0;
    let pageSize = 10;
    let sortColumn = null;
    let sortDirection = "asc";
    let pendingRows = null;

    const urls = {
        summary: "/approval-dashboard/summary-json",
        waiting: "/approval-dashboard/waiting-json",
        history: "/approval-dashboard/approve-json",
    };

    // My APP only: keep the last list on the phone so the screen is filled instantly while the fresh one loads.
    const cacheUser = window.approvalCacheUser || null;
    const painted = {};
    function cacheGet(name) {
        if (!cacheUser) return null;
        try { return JSON.parse(localStorage.getItem("appr_v1_" + cacheUser + "_" + name)); } catch (e) { return null; }
    }
    function cacheSet(name, value) {
        if (!cacheUser) return;
        try { localStorage.setItem("appr_v1_" + cacheUser + "_" + name, JSON.stringify(value)); } catch (e) {}
    }
    // manual refresh / pull-to-refresh skip the server's one-minute cache
    let forceFresh = false;
    const freshQs = () => (forceFresh ? "&fresh=1" : "");

    const tabIcon = { waiting: "✅", history: "📋" };
    const tabBadgeBg = {
        waiting: "bg-emerald-100 dark:bg-emerald-900/30",
        history: "bg-slate-100 dark:bg-slate-700",
    };

    function storeDoctypeOptions() {
        allDoctypeOptions = [];
        $("#approvalDoctype option").each(function () {
            allDoctypeOptions.push({ value: $(this).val(), text: $(this).text() });
        });
    }

    function filterDoctypeOptions(data) {
        const present = new Set(
            data.map(row => (row.docid || "").match(/^[A-Z]+/)?.[0]).filter(Boolean)
        );

        const $sel = $("#approvalDoctype");
        const current = $sel.val();

        $sel.empty();
        allDoctypeOptions.forEach(opt => {
            if (opt.value === "ALL" || opt.value === current || present.has(opt.value)) {
                $sel.append(new Option(opt.text, opt.value));
            }
        });

        // ── Namespaced trigger: refreshes Select2's own rendered label only.
        // A plain "change" here would also fire bindDoctype's handler below
        // and reload the tab with resetPage defaulting to true, yanking the
        // user back to page 1 on every background refresh. ──
        // the chosen doctype stays chosen, also when its last document has just been approved
        $sel.val(current || "ALL").trigger("change.select2");
    }

    function updateCountdown() {

        const el = document.getElementById("approvalCountdown");

        if (!el) return;

        const m = String(Math.floor(countdown / 60)).padStart(2, "0");
        const s = String(countdown % 60).padStart(2, "0");

        el.innerText = `${m}:${s}`;
    }

    function resetCountdown() {
        countdown = window.dashRefreshSeconds || 20;
        updateCountdown();
    }

    // ── Rebuilds the card list on a timer; pausing this while the user's
    // mouse is over the list keeps a mid-click refresh from yanking the
    // Doc ID link out from under them (the "blinking, needs several clicks" bug). ──
    // release = draw the new list even if the mouse was left over it (manual refresh, or back on this tab).
    function performRefresh(manual, release = manual === true) {
        if (release) {
            isHovering = false;
            refreshPending = false;
            pendingRows = null;
        }
        forceFresh = manual === true;
        resetCountdown();
        // Preserve the user's current page — this refresh fires on a timer,
        // not from a user action, so it shouldn't yank them back to page 1.
        const listDone = loadTab(activeTab, false, release);
        listDone.finally(() => { forceFresh = false; loadSummary(); });
        return listDone;
    }

    function startCountdown() {

        if (countdownTimer) {
            clearInterval(countdownTimer);
        }

        resetCountdown();

        countdownTimer = setInterval(() => {

            if (document.hidden) {
                return;
            }

            countdown--;

            updateCountdown();

            if (countdown <= 0) {

                if (isHovering) {
                    refreshPending = true;
                    countdown = 0;
                    updateCountdown();
                    return;
                }

                performRefresh();
            }

        }, 1000);
    }

    function bindHoverPause() {

        $("#approvalCardList").on("mouseenter", function () {
            isHovering = true;
        });

        $("#approvalCardList").on("mouseleave", function () {

            isHovering = false;

            // ── A fetch that started while the mouse was still over the list
            // (tab switch, filter, doctype change, initial load) can resolve
            // *after* the user hovers a row. Apply whatever it delivered now,
            // once the cursor is safely off the list, instead of at the moment
            // it arrived. ──
            if (pendingRows) {
                const rows = pendingRows;
                pendingRows = null;
                renderCardList(rows, false);
                filterDoctypeOptions(rows);
            }

            if (refreshPending) {
                refreshPending = false;
                performRefresh();
            }
        });
    }

    // ── Stat cards: count + relative-share progress bar ──
    function renderSummary(data) {

        // Let other widgets (e.g. the dashboard Menu tile badge) show the same waiting count.
        window.__approvalWaiting = data.waiting || 0;
        window.__approvalHandled = data.handled_today || 0;
        window.dispatchEvent(new CustomEvent('approval-summary', { detail: { waiting: window.__approvalWaiting, handled: window.__approvalHandled } }));

        const stats = {
            waiting: { count: data.waiting || 0 },
            longWaiting: { count: data.long_waiting || 0 },
            approvedToday: { count: data.approved_today || 0 },
        };

        const total = Object.values(stats).reduce((sum, s) => sum + s.count, 0) || 1;

        Object.entries(stats).forEach(([key, s]) => {
            $(`#${key}Count`).text(s.count);
            // KPI cards placed by Dashboard Setup: any element marked data-kpi-count="<key>" shows the same number
            $(`[data-kpi-count="${key}"]`).text(s.count).toggleClass('dsh-has', s.count > 0);

            const pct = Math.round((s.count / total) * 100);
            $(`#${key}Bar`).css("width", `${pct}%`);
        });
    }

    function loadSummary() {

        if (summaryRequest) {
            summaryRequest.abort();
        }

        summaryRequest = new AbortController();

        if (!painted.summary) {
            const cached = cacheGet("summary");
            if (cached) renderSummary(cached);
            painted.summary = true;
        }

        fetch(urls.summary, {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                "Accept": "application/json",
            },
            signal: summaryRequest.signal,
        })
            .then(response => {

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                return response.json();
            })
            .then(res => {
                renderSummary(res.data || {});
                cacheSet("summary", res.data || {});
            })
            .catch(err => {

                if (err.name !== "AbortError") {
                    console.error(err);
                }

            });
    }

    // ─── Waiting Approval + who the line is waiting on (same look as the Cost Control dashboard) ───

    const escHtml = (v) => String(v).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
    const titleCase = (v) => String(v).toLowerCase().replace(/(^|[\s.'-])([a-z])/g, (m, a, b) => a + b.toUpperCase());

    const AVATAR_COLORS = [
        ["#dbeafe", "#1d4ed8"], ["#d1ecff", "#1c71ae"], ["#fce7f3", "#be185d"],
        ["#dcfce7", "#15803d"], ["#ffedd5", "#c2410c"], ["#cffafe", "#0e7490"],
    ];

    function injectWaitingStyles() {
        if (document.getElementById("dsh-waiting-style")) return;
        const st = document.createElement("style");
        st.id = "dsh-waiting-style";
        st.textContent = `
            @keyframes dshPulse { 0% { box-shadow: 0 0 0 0 currentColor; opacity: 1 } 70% { box-shadow: 0 0 0 5px transparent; opacity: .6 } 100% { box-shadow: 0 0 0 0 transparent; opacity: 1 } }
            .dsh-wait-dot { width: 6px; height: 6px; border-radius: 9999px; background: currentColor; animation: dshPulse 1.8s ease-out infinite; }
            .dsh-av { width: 20px; height: 20px; border-radius: 9999px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.5rem; font-weight: 700; margin-left: -6px; border: 2px solid var(--dsh-av-ring, #fff); transition: transform .15s ease; }
            .dsh-av:first-child { margin-left: 0; }
            .dsh-wait:hover .dsh-av { transform: translateY(-2px); }
            .dsh-av-me { box-shadow: 0 0 0 1.5px var(--color-sky-600, #56b1f3); }
            .dark .dsh-wait { --dsh-av-ring: #1e293b; }
        `;
        document.head.appendChild(st);
    }

    function waitingApproverStatus(list, s, isDark) {
        injectWaitingStyles();

        const MAX_AV = 3;
        const names = list.map((a) => (a.me ? "You" : titleCase(a.name)));
        const full = names.join(", ");

        const avatars = list.slice(0, MAX_AV).map((a) => {
            const nm = titleCase(a.name);
            const initials = nm.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join("").toUpperCase() || "?";
            let h = 0;
            for (const ch of nm) h = (h * 31 + ch.charCodeAt(0)) >>> 0;
            const [bg, fg] = AVATAR_COLORS[h % AVATAR_COLORS.length];
            const style = isDark ? `background:${fg};color:#fff` : `background:${bg};color:${fg}`;
            return `<span class="dsh-av${a.me ? " dsh-av-me" : ""}" style="${style}">${escHtml(initials)}</span>`;
        }).join("");

        const more = list.length - MAX_AV;
        const moreHtml = more > 0
            ? `<span class="dsh-av" style="background:${isDark ? "#475569" : "#e2e8f0"};color:${isDark ? "#e2e8f0" : "#475569"}">+${more}</span>`
            : "";

        // short caption: up to two names, then "+N more"; "You" always comes first
        const sorted = [...names].sort((a, b) => (a === "You" ? -1 : b === "You" ? 1 : 0));
        const caption = sorted.length <= 2
            ? sorted.join(", ")
            : `${sorted.slice(0, 2).join(", ")} +${sorted.length - 2} more`;

        const cap = isDark ? "#94a3b8" : "#64748b";

        return `
            <div class="dsh-wait flex flex-col items-start gap-1" title="Waiting for: ${escHtml(full)}">
                <span style="background:${s.bg};color:${s.color};border:1px solid ${s.color}60" class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.6875rem] font-semibold whitespace-nowrap">
                    <span class="dsh-wait-dot"></span>Waiting Approval
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="flex items-center pl-0.5">${avatars}${moreHtml}</span>
                    <span class="max-w-[190px] truncate text-[0.6875rem]" style="color:${cap}">${escHtml(caption)}</span>
                </span>
            </div>`;
    }

    function approvalStatusBadge(row) {

        const isDark = document.documentElement.classList.contains("dark");

        const badge = (text, bg, color) =>
            `<span style="background:${bg};color:${color};border:1px solid ${color}60" class="inline-block shrink-0 rounded-full px-2.5 py-0.5 text-center text-[0.6875rem] font-semibold whitespace-nowrap">${text}</span>`;

        const doctype = (row.docid || "").match(/^[A-Z]+/)?.[0];

        if (["CS", "RP", "RFP", "RCA", "KO"].includes(doctype) && row.flag_imbudget && row.imbudgetid && row.status_imbudget !== "C") {
            return isDark
                ? badge("Waiting IM Budget", "rgba(245,158,11,0.15)", "#fbbf24")
                : badge("Waiting IM Budget", "rgba(245,158,11,0.12)", "#b45309");
        }

        if (row.status === "P" && row.safety_wait) {
            return isDark
                ? badge("Waiting for Tenant to Upload Safety Regulation", "rgba(245,158,11,0.15)", "#fbbf24")
                : badge("Waiting for Tenant to Upload Safety Regulation", "rgba(245,158,11,0.12)", "#b45309");
        }

        const map = isDark ? {
            P: { text: "Waiting Approval", bg: "rgba(86, 177, 243,0.15)", color: "#93c5fd" },
            A: { text: "Approved",         bg: "rgba(34,197,94,0.15)",  color: "#86efac" },
        } : {
            P: { text: "Waiting Approval", bg: "rgba(86, 177, 243,0.1)", color: "#2563eb" },
            A: { text: "Approved",         bg: "rgba(34,197,94,0.1)",  color: "#16a34a" },
        };

        const s = map[row.status] || { text: "Unknown", bg: "rgba(156,163,175,0.1)", color: "#6b7280" };

        if (row.status === "P" && Array.isArray(row.waiting_approvers) && row.waiting_approvers.length) {
            return waitingApproverStatus(row.waiting_approvers, s, isDark);
        }

        return badge(s.text, s.bg, s.color);
    }

    // Some doctypes (e.g. TRN) need a query string appended after the hid
    // to route to the right tab/state on the target page.
    function rowHref(row) {
        return `${row.url}/${row.hid}${row.query || ""}`;
    }

    function renderCard(row, tab) {

        const href = rowHref(row);
        const subtitle = [row.cpnyid, row.departementid].filter(Boolean).join(" • ");
        const when = row.docdate;

        return `
            <a href="${href}" target="_blank" rel="noopener noreferrer"
                class="-mx-4 flex items-start gap-3 px-4 py-3 transition-colors hover:bg-slate-50 dark:hover:bg-slate-700/30">

                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ${tabBadgeBg[tab]} text-base">
                    ${tabIcon[tab]}
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">${row.docid}</span>
                        ${approvalStatusBadge(row)}
                    </div>
                    <div class="mt-0.5 flex flex-wrap items-center gap-1 text-xs text-slate-400 dark:text-slate-500">
                        ${subtitle ? `<span class="truncate">${subtitle}</span>` : ""}
                        ${subtitle && when ? `<span>•</span>` : ""}
                        ${when ? `<span>${when}</span>` : ""}
                    </div>
                    ${row.infohd ? `<div class="mt-0.5 truncate text-xs text-slate-400 dark:text-slate-500">${row.infohd}</div>` : ""}
                </div>
            </a>
        `;
    }

    function sortableHeader(col, label) {
        const active = sortColumn === col;
        const icon = active ? (sortDirection === "asc" ? "▲" : "▼") : "⇅";
        const iconClass = active ? "text-slate-700 dark:text-slate-200" : "text-slate-300 dark:text-slate-600";
        return `<th class="cursor-pointer select-none px-3 py-2 font-semibold transition-colors hover:text-slate-700 dark:hover:text-slate-300" data-sort="${col}">${label}<span class="ml-1 inline-block text-[0.625rem] ${iconClass}">${icon}</span></th>`;
    }

    function compareSortValues(a, b) {
        return a.localeCompare(b, undefined, { numeric: true, sensitivity: "base" });
    }

    function getSortValue(row, column) {
        switch (column) {
            case "docid":   return (row.docid || "").toString();
            case "company": return (row.cpnyid || "").toString();
            case "dept":    return (row.departementid || "").toString();
            case "date":    return (row.docdate || "").toString();
            case "desc":    return (row.infohd || "").toString();
            case "creator": return (row.created_name || "").toString();
            case "created": return (row.created_at || "").toString();
            case "status":  return row.status === "P" && Array.isArray(row.waiting_approvers) && row.waiting_approvers.length ? "Waiting Approval" : approvalStatusBadge(row).replace(/<[^>]*>/g, "").trim();
            default:        return "";
        }
    }

    function applySort(rows) {
        if (!sortColumn) return rows;
        const sorted = rows.slice().sort((a, b) =>
            compareSortValues(getSortValue(a, sortColumn), getSortValue(b, sortColumn))
        );
        return sortDirection === "desc" ? sorted.reverse() : sorted;
    }

    // ── Private note (COSTCTRLACCESS: any doctype below; GAACCESS: VCR/BCR
    // docs they're on the approval line for — server enforces the actual scoping) ──
    const COST_CTRL_NOTE_DOCTYPES = ["CS", "PB", "PJ", "PK", "PT", "IM"];
    const GA_NOTE_DOCTYPES = ["VCR", "BCR"];

    function canShowPrivateNote(doctype) {
        const access = window.privateNoteAccess || {};
        if (access.costCtrl && COST_CTRL_NOTE_DOCTYPES.includes(doctype)) return true;
        if (access.ga && GA_NOTE_DOCTYPES.includes(doctype)) return true;
        return false;
    }

    function privateNoteButton(row) {
        const doctype = (row.docid || "").match(/^[A-Z]+/)?.[0];
        if (!doctype || !canShowPrivateNote(doctype)) return "";

        return `
            <button type="button" class="private-note-btn relative inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-600 text-white shadow transition hover:bg-gray-700"
                data-doctype="${doctype}" data-refnbr="${row.docid}" title="Private Note">
                🗒️
                <span class="note-count-badge absolute -top-1 -right-1 hidden min-w-4 rounded-full bg-red-500 px-1 text-[0.625rem] font-bold leading-4 text-white" data-refnbr="${row.docid}"></span>
            </button>`;
    }

    function refreshPrivateNoteCounts() {
        const byDoctype = {};

        Array.from(document.querySelectorAll(".private-note-btn")).forEach((el) => {
            const doctype = el.dataset.doctype;
            const refnbr = el.dataset.refnbr;
            if (!doctype || !refnbr) return;
            if (!byDoctype[doctype]) byDoctype[doctype] = [];
            byDoctype[doctype].push(refnbr);
        });

        Object.keys(byDoctype).forEach((doctype) => {
            const refnbrs = byDoctype[doctype];

            fetch(`/private-notes-counts/${doctype}?refnbrs=${encodeURIComponent(refnbrs.join(","))}`, {
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    Accept: "application/json",
                },
            })
                .then((r) => r.json())
                .then((res) => {
                    const counts = res.counts || {};
                    Object.keys(counts).forEach((refnbr) => {
                        applyPrivateNoteCount(refnbr, counts[refnbr]);
                    });
                })
                .catch((err) => console.error("Error loading private note counts:", err));
        });
    }

    function applyPrivateNoteCount(refnbr, count) {
        const badge = document.querySelector(`.note-count-badge[data-refnbr="${CSS.escape(refnbr)}"]`);
        if (!badge) return;
        if (count > 0) {
            badge.textContent = count > 99 ? "99+" : count;
            badge.classList.remove("hidden");
        } else {
            badge.classList.add("hidden");
        }
    }

    function renderDescCell(html) {
        const raw = (html || "").toString();
        if (!raw || raw === "-") return raw || "-";

        return `
            <div class="desc-cell">
                <div class="desc-collapsed line-clamp-2">${raw}</div>
                <button type="button" class="desc-toggle mt-1 hidden text-[0.6875rem] font-semibold text-indigo-600 hover:underline dark:text-indigo-400">See more detail</button>
            </div>
        `;
    }

    // ── line-clamp only crops visually; whether a row actually overflows
    // depends on the real rendered content (bullet lists, line breaks), so
    // that can only be measured after the HTML lands in the DOM. ──
    function adjustDescToggles(container) {
        container.find(".desc-collapsed").each(function () {
            const overflowing = this.scrollHeight > this.clientHeight + 1;
            $(this).next(".desc-toggle").toggleClass("hidden", !overflowing);
        });
    }

    function renderApprovalTable(rows, tab) {
        const dateLabel = tab === "history" ? "Date" : "Since";
        const showNoteCol = tab === "waiting" && rows.some(row => privateNoteButton(row) !== "");

        const rowsHtml = rows.map(row => {
            const href = rowHref(row);
            const noteHtml = showNoteCol ? privateNoteButton(row) : "";

            return `
                <tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-700/30">
                    <td class="whitespace-nowrap px-3 py-2 align-top">
                        <a href="${href}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-md bg-gray-700 px-2 py-1 text-[0.6875rem] font-bold text-white transition-colors hover:bg-gray-800 dark:bg-blue-700 dark:hover:bg-blue-600">${row.docid}</a>
                    </td>
                    <td class="whitespace-nowrap px-3 py-2 align-top text-slate-600 dark:text-slate-300">${row.created_label || "-"}</td>
                    <td class="whitespace-nowrap px-3 py-2 align-top text-slate-600 dark:text-slate-300">${row.cpnyid || "-"}</td>
                    <td class="whitespace-nowrap px-3 py-2 align-top text-slate-600 dark:text-slate-300">${row.departementid || "-"}</td>
                    <td class="px-3 py-2 align-top text-slate-600 dark:text-slate-300">${renderDescCell(row.infohd)}</td>
                    <td class="whitespace-nowrap px-3 py-2 align-top text-slate-600 dark:text-slate-300">${$("<i>").text(row.created_name || "").html()}</td>
                    <td class="whitespace-nowrap px-3 py-2 align-top text-slate-600 dark:text-slate-300">${row.docdate || "-"}</td>
                    <td class="whitespace-nowrap px-3 py-2 align-top">${approvalStatusBadge(row)}</td>
                    ${showNoteCol ? `<td class="whitespace-nowrap px-3 py-2 align-top">${noteHtml}</td>` : ""}
                </tr>
            `;
        }).join("");

        return `
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        <tr>
                            ${sortableHeader("docid", "Doc ID")}
                            ${sortableHeader("created", "Created At")}
                            ${sortableHeader("company", "Company")}
                            ${sortableHeader("dept", "Dept")}
                            ${sortableHeader("desc", "Purpose")}
                            ${sortableHeader("creator", "Created By")}
                            ${sortableHeader("date", dateLabel === "Since" ? "Waiting Since" : dateLabel)}
                            ${sortableHeader("status", "Status")}
                            ${showNoteCol ? `<th class="px-3 py-2 font-semibold"></th>` : ""}
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        ${rowsHtml}
                    </tbody>
                </table>
            </div>
        `;
    }

    // Card layout for the My Page app (window.approvalCardMode): same data and links as the table, no columns.
    function renderApprovalCards(rows, tab) {
        const dateLabel = tab === "history" ? "Date" : "Since";
        const showNote = tab === "waiting";

        return `<div class="ap-cards">` + rows.map(row => {
            const href = rowHref(row);
            const acc = row.status === "A" ? "#10b981" : "#3b82f6";
            const note = showNote ? privateNoteButton(row) : "";

            return `
                <div class="ap-card" style="--acc:${acc}">
                    <div class="ap-head">
                        <a href="${href}" target="_blank" rel="noopener noreferrer" class="ap-id">${row.docid}</a>
                        <span class="ap-head-r">${note}${approvalStatusBadge(row)}</span>
                    </div>
                    ${row.infohd ? `<div class="ap-desc">${renderDescCell(row.infohd)}</div>` : ""}
                    <div class="ap-meta">
                        ${row.cpnyid ? `<span class="ap-chip">${row.cpnyid}</span>` : ""}
                        ${row.departementid ? `<span class="ap-chip">${row.departementid}</span>` : ""}
                        <span class="ap-date">${dateLabel} · ${row.docdate || "-"}</span>
                    </div>
                </div>`;
        }).join("") + `</div>`;
    }

    function applySearchFilter(rows) {


        const term = ($("#approvalSearch").val() || "").trim().toLowerCase();

        if (!term) return rows;

        return rows.filter(row =>
            [row.docid, row.cpnyid, row.departementid, row.infohd, row.created_name]
                .some(f => (f || "").toString().toLowerCase().includes(term))
        );
    }

    function draw() {

        let filtered = applySearchFilter(allRows);

        if (activeTab === "waiting" || activeTab === "history") {
            filtered = applySort(filtered);
        }

        const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));

        currentPage = Math.min(currentPage, totalPages - 1);

        const start = currentPage * pageSize;
        const pageRows = filtered.slice(start, start + pageSize);

        const list = $("#approvalCardList");
        list.empty();

        if (pageRows.length === 0) {
            $("#approvalEmptyState").removeClass("hidden");
        } else {
            $("#approvalEmptyState").addClass("hidden");
            if (activeTab === "waiting" || activeTab === "history") {
                list.html(window.approvalCardMode ? renderApprovalCards(pageRows, activeTab) : renderApprovalTable(pageRows, activeTab));
                adjustDescToggles(list);
            } else {
                pageRows.forEach(row => list.append(renderCard(row, activeTab)));
            }
        }

        const from = filtered.length === 0 ? 0 : start + 1;
        const to = Math.min(start + pageSize, filtered.length);

        $("#approvalPaginationInfo").text(`Showing ${from} to ${to} of ${filtered.length} entries`);

        $("#approvalPrevPage").prop("disabled", currentPage === 0);
        $("#approvalNextPage").prop("disabled", currentPage >= totalPages - 1);

        if (activeTab === "waiting") refreshPrivateNoteCounts();
    }

    function renderCardList(rows, resetPage = true) {
        allRows = rows;
        if (resetPage) {
            currentPage = 0;
        }
        draw();
    }

    function loadTab(tab, resetPage = true, force = false) {

        if (dataRequest) {
            dataRequest.abort();
        }

        dataRequest = new AbortController();

        const doctype =
            $("#approvalDoctype").val() || "ALL";

        let url = urls.waiting;

        if (tab === "history") {
            url = urls.history;
        }

        url += `?doctype=${encodeURIComponent(doctype)}${freshQs()}`;

        const cacheName = `list_${tab}_${doctype}`;
        if (!painted[cacheName]) {
            const cached = cacheGet(cacheName);
            if (cached && Array.isArray(cached.rows) && !isHovering) renderCardList(cached.rows, resetPage);
            painted[cacheName] = true;
        }

        return fetch(url, {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                "Accept": "application/json",
            },
            signal: dataRequest.signal,
        })
            .then(response => {

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                return response.json();
            })
            .then(res => {

                const rows = res.data || [];
                cacheSet(cacheName, { rows: rows, at: Date.now() });

                // ── Never swap the table out from under a hovering cursor,
                // even if this fetch was already in flight before the mouse
                // arrived — hold the result and apply it on mouseleave. ──
                if (isHovering && !force) {
                    pendingRows = rows;
                    return;
                }

                renderCardList(rows, resetPage);

                filterDoctypeOptions(rows);

            })
            .catch(err => {

                if (err.name !== "AbortError") {
                    console.error(err);
                }

            });
    }

    function activateTab(tab) {

        activeTab = tab;
        sortColumn = null;
        sortDirection = "asc";

        ["waiting", "history"].forEach(name => {

            const btn = document.getElementById(`tab-${name}`);

            if (!btn) return;

            if (name === tab) {

                btn.className =
                    "rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-200 bg-black text-white shadow-sm dark:bg-zinc-700";

            } else {

                btn.className =
                    "rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-all duration-200 hover:bg-slate-50 hover:border-slate-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700";
            }
        });

        return loadTab(tab);
    }

    function bindSearch() {

        $("#approvalSearch").on("keyup", function () {
            currentPage = 0;
            draw();
        });
    }

    function bindSort() {

        $("#approvalCardList").on("click", "th[data-sort]", function () {

            const col = $(this).data("sort");

            if (sortColumn === col) {
                sortDirection = sortDirection === "asc" ? "desc" : "asc";
            } else {
                sortColumn = col;
                sortDirection = "asc";
            }

            draw();
        });
    }

    function bindDescToggle() {

        $("#approvalCardList").on("click", ".desc-toggle", function (e) {
            e.preventDefault();
            e.stopPropagation();

            const $collapsed = $(this).prev(".desc-collapsed");
            const isCollapsed = $collapsed.hasClass("line-clamp-2");

            $collapsed.toggleClass("line-clamp-2");
            $(this).text(isCollapsed ? "Show less" : "See more detail");
        });
    }

    function bindPageSize() {

        $("#approvalPageSize").on("change", function () {
            pageSize = parseInt($(this).val(), 10) || 10;
            currentPage = 0;
            draw();
        });
    }

    function bindDoctype() {

        $("#approvalDoctype").on("change", function () {

            loadTab(activeTab);

        });
    }

    function bindPagination() {

        $("#approvalPrevPage").on("click", () => {
            if (currentPage > 0) {
                currentPage--;
                draw();
            }
        });

        $("#approvalNextPage").on("click", () => {
            currentPage++;
            draw();
        });
    }

    function bindOpenAll() {

        $("#openAllWaiting").on("click", function () {

            if (activeTab !== "waiting") {
                return;
            }

            const rows = applySearchFilter(allRows);

            rows.forEach(row => {

                if (row.url && row.hid) {

                    window.open(
                        rowHref(row),
                        "_blank"
                    );
                }

            });
        });
    }

    function bindEvents() {

        // KPI card -> the tab it counts (the tab buttons keep doing the real work)
        $(document).on("click", "[data-open-approval-tab]", function () {
            $("#tab-" + $(this).data("openApprovalTab")).trigger("click");
        });

        $("#tab-waiting")
            .on("click", () => activateTab("waiting"));

        $("#tab-history")
            .on("click", () => activateTab("history"));

        $("#refreshApproval")
            .on("click", () => performRefresh(true));

        $("#applyApprovalFilter")
            .on("click", () => loadTab(activeTab));

        bindSearch();
        bindSort();
        bindDescToggle();
        bindPageSize();
        bindDoctype();
        bindPagination();
        bindOpenAll();
        bindHoverPause();

        $(document).on("click", ".private-note-btn", function () {
            if (!window.PrivateNote) return;
            const doctype = this.dataset.doctype;
            const refnbr  = this.dataset.refnbr;
            window.PrivateNote.open(doctype, refnbr, refnbr);
        });

        $(document).on("privatenote:count-updated", function (e, doctype, refnbr, count) {
            if (!refnbr) return;
            applyPrivateNoteCount(refnbr, count);
        });
    }

    function init() {

        if (!$("#approvalCardList").length) {
            return;
        }

        storeDoctypeOptions();

        $("#approvalDoctype").select2({
            width: "100%",
            minimumResultsForSearch: 5,
            dropdownParent: $("#approvalDoctypeWrap"),
        });

        bindEvents();

        // list first, counters right after it: both need the same heavy lookup, so the second reuses the first's result
        activateTab("waiting").finally(() => loadSummary());

        startCountdown();

        document.addEventListener("visibilitychange", () => {

            if (document.hidden) {
                return;
            }

            performRefresh(false, true);

        });
    }

    $(document).ready(function () {
        init();
    });

})();
