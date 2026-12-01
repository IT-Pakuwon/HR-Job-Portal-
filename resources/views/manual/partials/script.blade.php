<script>
    // Manual Book shell. Page files keep their own Alpine scope (lang, openSection);
    // every name here starts with "mb" so the two never collide.
    window.manualBook = function () {
        // DOM nodes behind the "On this page" list (kept out of Alpine state so they are not proxied).
        let anchors = [];

        // Text of a node, skipping the language that is currently hidden.
        const textOf = (node) => {
            let out = '';
            node.childNodes.forEach((child) => {
                if (child.nodeType === 3) {
                    out += child.textContent;
                } else if (child.nodeType === 1) {
                    const hiddenLang = child.style.display === 'none' &&
                        (child.getAttribute('x-show') || '').includes('lang');
                    if (!hiddenLang) out += ' ' + textOf(child);
                }
            });
            return out;
        };
        const clean = (text) => text.replace(/\s+/g, ' ').trim();

        return {
            mbQuery: '',
            mbDrawer: false,
            mbLang: localStorage.getItem('manual_lang') || 'id',
            mbHasLang: false,
            mbToc: [],
            mbActive: null,
            mbActiveChapter: null,
            mbProgress: 0,
            mbMinutes: 0,
            mbZoom: null,

            init() {
                // wait for the page file's own x-data to start
                setTimeout(() => this.mbSetup(), 60);
            },

            mbPage() {
                return this.$refs.doc ? this.$refs.doc.firstElementChild : null;
            },

            mbSetup() {
                const active = this.$root.querySelector('.mb-nav .is-active');
                if (active) active.scrollIntoView({ block: 'nearest' });

                const page = this.mbPage();
                if (!page) return;

                this.mbHasLang = typeof window.Alpine.$data(page).setLang === 'function';
                this.mbMarkMissingImages(page);
                this.mbRefresh();
            },

            mbRefresh() {
                const page = this.mbPage();
                if (!page) return;

                const toc = [];
                anchors = [];

                page.querySelectorAll('button.justify-between.px-6, div.px-6.py-4.font-semibold, h2, h3')
                    .forEach((el, id) => {
                        if (el.closest('.border-gray-300')) return; // the dummy-data notice

                        const title = clean(textOf(el.tagName === 'BUTTON' ? (el.firstElementChild || el) : el));
                        if (!title) return;

                        const item = { id: id, title: title, subs: [] };
                        const isSub = el.tagName === 'H3' && toc.length > 0;

                        if (isSub) toc[toc.length - 1].subs.push(item);
                        else toc.push(item);

                        anchors.push({ el: el, id: id, chapter: isSub ? toc[toc.length - 1].id : id });
                    });

                this.mbToc = toc;
                this.mbMinutes = Math.max(1, Math.round(clean(textOf(page)).split(' ').length / 200));
                this.mbScroll();
            },

            mbSetLang(lang) {
                this.mbLang = lang;
                const page = this.mbPage();
                if (!page) return;
                window.Alpine.$data(page).setLang(lang);
                setTimeout(() => this.mbRefresh(), 60);
            },

            mbScroll() {
                const box = this.$refs.scroll;
                if (!box) return;

                const max = box.scrollHeight - box.clientHeight;
                this.mbProgress = max > 0 ? Math.min(100, (box.scrollTop / max) * 100) : 0;

                const line = box.getBoundingClientRect().top + 140;
                const visible = anchors.filter((a) => a.el.offsetParent !== null);
                const passed = visible.filter((a) => a.el.getBoundingClientRect().top < line);
                const current = passed.length ? passed[passed.length - 1] : visible[0];

                this.mbActive = current ? current.id : null;
                this.mbActiveChapter = current ? current.chapter : null;
            },

            mbGo(id) {
                const target = anchors.find((a) => a.id === id);
                if (!target) return;

                // open the chapter first when it is collapsed
                const card = target.el.closest('div.rounded-xl.border');
                const button = card ? card.querySelector(':scope > button') : null;
                let wait = 0;
                if (button && button.nextElementSibling && button.nextElementSibling.style.display === 'none') {
                    button.click();
                    wait = 260;
                }

                setTimeout(() => target.el.scrollIntoView({ behavior: 'smooth', block: 'start' }), wait);
            },

            mbToTop() {
                this.$refs.scroll.scrollTo({ top: 0, behavior: 'smooth' });
            },

            mbDocClick(event) {
                const img = event.target.closest('img');
                if (img) {
                    const holder = img.closest('figure, div');
                    const caption = holder ? holder.querySelector('figcaption, p') : null;
                    this.mbZoom = { src: img.src, caption: caption ? clean(textOf(caption)) : '' };
                    return;
                }

                const button = event.target.closest('button.justify-between.px-6');
                if (!button) return;

                // opening a chapter closes the one above it, so bring the clicked title back into view
                setTimeout(() => {
                    const box = this.$refs.scroll;
                    if (button.getBoundingClientRect().top < box.getBoundingClientRect().top + 60) {
                        button.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                    this.mbScroll();
                }, 300);
            },

            mbMarkMissingImages(page) {
                const mark = (img) => {
                    if (img.classList.contains('mb-missing')) return;
                    img.classList.add('mb-missing');
                    const box = document.createElement('div');
                    box.className = 'mb-noimg';
                    box.innerHTML = '<i class="far fa-image"></i><span>Screenshot not available yet</span>';
                    img.after(box);
                };

                page.querySelectorAll('img').forEach((img) => {
                    if (img.complete && !img.naturalWidth) mark(img);
                    else img.addEventListener('error', () => mark(img), { once: true });
                });
            },

            mbMatch(haystack) {
                const query = this.mbQuery.trim().toLowerCase();
                return !query || (haystack || '').includes(query);
            },

            mbKey(event) {
                if (event.key === 'Escape') {
                    this.mbZoom = null;
                    this.mbDrawer = false;
                    return;
                }
                const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName) || event.target.isContentEditable;
                if (event.key === '/' && !typing) {
                    event.preventDefault();
                    this.mbDrawer = true;
                    this.$refs.sideSearch.focus();
                }
            },
        };
    };
</script>
