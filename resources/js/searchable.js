// ==== Searchable select: ubah <select class="js-searchable"> jadi kotak yang bisa
// diketik buat nyaring opsi. Opsi & status disabled dibaca live dan dipantau lewat
// MutationObserver, jadi select yang opsinya berubah belakangan (Kab/Kota yang
// nunggu Provinsi) tetap ikut update.
//
// Atribut opsional di <select>:
//   data-placeholder  : teks placeholder kotak
//   data-allow-custom : "1" = teks yang diketik boleh dipakai walau gak ada di daftar
//   data-maxlength    : batas karakter untuk mode allow-custom
//   data-allow-empty  : "1" = opsi value="" (mis. "Semua unit") ikut tampil & bisa dipilih
// <optgroup> didukung: judul grup tampil sebagai header di daftar.
//
// DESAIN: semua tampilan ada di blok "TAMPILAN" di bawah. Ubah di situ untuk
// mengganti warna/radius/bayangan semua dropdown sekaligus.
// ====
(function () {
    // ===================== TAMPILAN =====================
    const INPUT_BASE =
        'w-full rounded-lg border bg-white pl-3.5 pr-10 py-2.5 text-sm text-slate-800 ' +
        'placeholder:text-slate-400 outline-none transition duration-150 ' +
        'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400';
    const INPUT_NORMAL = 'ss-input border-gray-200 hover:border-gray-300';
const INPUT_ERROR = 'ss-input ss-error border-red-400 hover:border-red-400';

    const LIST_BASE =
        'ss-list absolute left-0 right-0 z-30 max-h-72 overflow-y-auto rounded-xl border border-slate-200 ' +
        'bg-white p-1.5 text-sm shadow-xl shadow-slate-900/10 hidden';
    const LIST_BELOW = ['top-full', 'mt-1.5'];
    const LIST_ABOVE = ['bottom-full', 'mb-1.5'];

    const ITEM_BASE = 'flex items-start justify-between gap-3 rounded-lg py-2 pr-3 leading-snug cursor-pointer';
    const ITEM_IDLE = 'text-slate-700';
    const ITEM_ACTIVE = 'text-blue-600 font-medium';
    const ITEM_DISABLED = 'cursor-not-allowed text-slate-300';
    const ITEM_HILITE = 'bg-slate-100';
    const HEADER_BASE = 'select-none px-3 pb-1.5 pt-3 text-xs font-semibold leading-snug text-slate-500';

    const CHEVRON_SVG =
        '<svg xmlns="http://www.w3.org/2000/svg" class="ss-chevron h-4 w-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>';
    const CHECK_SVG =
        '<svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-4 w-4 flex-shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>';

    // Animasi muncul + scrollbar tipis: ditaruh di CSS biasa supaya tidak bergantung
    // pada konfigurasi Tailwind.
    if (!document.getElementById('searchable-style')) {
        const style = document.createElement('style');
        style.id = 'searchable-style';
        style.textContent =
            '@keyframes ss-pop{from{opacity:0;transform:translateY(-4px) scale(.98)}to{opacity:1;transform:none}}' +
            '.ss-pop{animation:ss-pop .14s ease-out}' +
            '.ss-list{scrollbar-width:thin;scrollbar-color:#cbd5e1 transparent}';
            '.ss-input:focus{border-color:#93c5fd;box-shadow:0 0 0 3px rgba(59,130,246,.12)}' +
'.ss-input.ss-error:focus{border-color:#f87171;box-shadow:0 0 0 3px rgba(239,68,68,.12)}' +
        document.head.appendChild(style);
    }
    // ====================================================

    // Tampilan kotak seragam untuk semua dropdown. Status error dibaca dari class
    // border-red-* yang dipasang Blade di <select>.
    function buildInputClass(select) {
        const isError = Array.from(select.classList).some(function (c) {
            return c.indexOf('border-red') === 0;
        });
        return INPUT_BASE + ' ' + (isError ? INPUT_ERROR : INPUT_NORMAL);
    }

    // Label opsi dirapikan (spasi/baris baru beruntun jadi satu spasi).
    function labelOf(o) {
        return o.textContent.replace(/\s+/g, ' ').trim();
    }

    // Judul <optgroup> tempat opsi berada ('' kalau tidak di dalam grup).
    function groupOf(o) {
        const p = o.parentElement;
        return (p && p.tagName === 'OPTGROUP') ? (p.label || '').replace(/\s+/g, ' ').trim() : '';
    }

    // Isi teks ke elemen, bagian yang cocok dengan ketikan diberi highlight lembut.
    function fillText(el, text, f) {
        const i = f ? text.toLowerCase().indexOf(f) : -1;
        if (i < 0) {
            el.textContent = text;
            return;
        }
        el.appendChild(document.createTextNode(text.slice(0, i)));
        const mark = document.createElement('mark');
        mark.className = 'rounded bg-amber-100 px-0.5 text-inherit';
        mark.textContent = text.slice(i, i + f.length);
        el.appendChild(mark);
        el.appendChild(document.createTextNode(text.slice(i + f.length)));
    }

    function enhanceSearchable(select) {
        if (!select || select.dataset.searchEnhanced) return;
        select.dataset.searchEnhanced = '1';

        const originalParent = select.parentElement;
        // sembunyikan ikon panah bawaan markup (hanya yang langsung di parent select),
        // biar gak dobel sama ikon di bawah
        const existingIcon = originalParent.querySelector(':scope > svg');
        if (existingIcon) existingIcon.style.display = 'none';

        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-full min-w-0';

        const input = document.createElement('input');
        input.type = 'text';
        input.autocomplete = 'off';
        input.className = buildInputClass(select);

        // `required` dipindah ke kotak teks. Select asli disembunyikan, dan select hidden
        // yang required bikin browser menolak submit ("invalid form control is not focusable").
        const isRequired = select.hasAttribute('required');

        // Mode "boleh ketik manual" (opt-in lewat data-allow-custom="1"): teks yang tidak ada
        // di daftar disimpan sebagai opsi tambahan (data-custom) di select asli, jadi form
        // tetap mengirim nilai lewat select seperti biasa.
        const allowCustom = select.dataset.allowCustom === '1';
        // Opsi value="" (mis. "Tanpa surat", "Semua unit") ikut tampil & bisa dipilih.
        const allowEmpty = select.dataset.allowEmpty === '1';
        const maxLen = parseInt(select.dataset.maxlength || '', 10);
        if (allowCustom && maxLen > 0) input.maxLength = maxLen;
        if (isRequired) {
            input.setAttribute('required', 'required');
            select.removeAttribute('required');
        }

        // Teks yang diketik tapi belum dipilih dari daftar = belum valid.
        function syncValidity() {
            if (!isRequired) return;
            if (allowCustom) {
                input.setCustomValidity(input.value.trim() ? '' : 'Pilih dari daftar atau ketik sendiri.');
                return;
            }
            input.setCustomValidity(select.value ? '' : 'Pilih salah satu opsi dari daftar.');
        }

        const iconWrap = document.createElement('span');
        iconWrap.className = 'pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400';
        iconWrap.innerHTML = CHEVRON_SVG;
        const chevron = iconWrap.firstElementChild;

        const list = document.createElement('ul');
        list.className = LIST_BASE + ' ' + LIST_BELOW.join(' ');

        let highlighted = -1;

        // Opsi hasil ketikan manual (data-custom) tidak ikut tampil di daftar saran.
        // Opsi value="" hanya ikut kalau data-allow-empty="1".
        function liveOptions() {
            return Array.from(select.options).filter(function (o) {
                return !o.hasAttribute('data-custom') && (o.value !== '' || allowEmpty);
            });
        }

        // Cocokkan teks ketikan dengan opsi yang ada: label penuh, nilai, atau kode sebelum
        // tanda "—" (mis. "ls" -> "LS — Pembayaran Langsung").
        function findMatch(text) {
            const t = (text || '').replace(/\s+/g, ' ').trim().toLowerCase();
            if (!t) return null;
            return liveOptions().find(function (o) {
                const lbl = labelOf(o).toLowerCase();
                return lbl === t || o.value.toLowerCase() === t || lbl.split('—')[0].trim() === t;
            }) || null;
        }

        function customOption() {
            let o = select.querySelector('option[data-custom]');
            if (!o) {
                o = document.createElement('option');
                o.setAttribute('data-custom', '1');
                select.appendChild(o);
            }
            return o;
        }

        // Terapkan teks yang diketik ke select asli (opsi cocok, atau opsi custom).
        function commitText() {
            const text = input.value.replace(/\s+/g, ' ').trim();
            const before = select.value;
            const match = findMatch(text);

            if (match) {
                select.value = match.value;
            } else if (text) {
                const o = customOption();
                o.value = text;
                o.textContent = text;
                o.selected = true;
            } else {
                select.value = '';
                if (select.value !== '') select.selectedIndex = -1;
            }

            syncValidity();
            if (select.value !== before) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function itemEls() {
            return Array.from(list.children).filter(function (li) { return li.dataset.value !== undefined; });
        }

        function setHighlight(idx, scroll) {
            highlighted = idx;
            const items = itemEls();
            items.forEach(function (li, i) {
                li.classList.toggle(ITEM_HILITE, i === idx);
            });
            if (scroll && items[idx]) items[idx].scrollIntoView({ block: 'nearest' });
        }

        function addHeader(text) {
            const li = document.createElement('li');
            li.className = HEADER_BASE + (list.children.length ? ' mt-1.5 border-t border-slate-100' : '');
            li.textContent = text;
            list.appendChild(li);
        }

        function addMessage(text) {
            const li = document.createElement('li');
            li.className = 'px-3 py-6 text-center text-xs text-slate-400';
            li.textContent = text;
            list.appendChild(li);
        }

        function renderList(filterText) {
            const f = (filterText || '').trim().toLowerCase();
            list.innerHTML = '';
            highlighted = -1;

            // cocok ke label opsi ATAU judul grupnya (ketik "SK.2" -> semua IKU di grup itu)
            const filtered = liveOptions().filter(function (o) {
                if (!f) return true;
                return labelOf(o).toLowerCase().includes(f) || groupOf(o).toLowerCase().includes(f);
            });

            const bisaPakaiTeks = allowCustom && f !== '' && !findMatch(filterText);

            function addUseTextRow() {
                const li = document.createElement('li');
                li.className = 'cursor-pointer rounded-lg px-3 py-2 text-blue-600 hover:bg-blue-50' +
                    (list.children.length ? ' mt-1' : '');
                li.textContent = 'Gunakan "' + filterText.replace(/\s+/g, ' ').trim() + '"';
                li.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    commitText();
                    closeList();
                });
                list.appendChild(li);
            }

            if (filtered.length === 0) {
                if (bisaPakaiTeks) {
                    addUseTextRow();
                    return;
                }
                addMessage('Tidak ada hasil yang cocok');
                return;
            }

            let lastGroup = '';
            let itemIdx = 0; // indeks di antara item yang bisa dipilih (header tidak dihitung)

            filtered.forEach(function (o) {
                const g = groupOf(o);
                if (g !== lastGroup) {
                    if (g) addHeader(g);
                    lastGroup = g;
                }

                const isSelected = o.value === select.value;
                const idx = itemIdx;
                const li = document.createElement('li');
                li.dataset.value = o.value;

                const text = document.createElement('span');
                text.className = 'min-w-0 flex-1';
                fillText(text, labelOf(o), f);
                li.appendChild(text);

                const pad = g ? 'pl-5' : 'pl-3';

                if (o.disabled) {
                    li.className = ITEM_BASE + ' ' + pad + ' ' + ITEM_DISABLED;
                    li.addEventListener('mousedown', function (e) { e.preventDefault(); });
                } else {
                    li.className = ITEM_BASE + ' ' + pad + ' ' + (isSelected ? ITEM_ACTIVE : ITEM_IDLE);
                    if (isSelected) li.insertAdjacentHTML('beforeend', CHECK_SVG);
                    li.addEventListener('mouseenter', function () { setHighlight(idx, false); });
                    li.addEventListener('mousedown', function (e) {
                        e.preventDefault(); // biar blur gak duluan nutup list sebelum klik kepilih
                        pick(o);
                    });
                }
                list.appendChild(li);

                // tanpa filter: arahkan highlight ke opsi yang lagi terpilih
                if (!f && isSelected) highlighted = idx;
                itemIdx++;
            });

            if (bisaPakaiTeks) addUseTextRow();
        }

        function pick(o) {
            if (o.disabled) return;
            select.value = o.value;
            input.value = labelOf(o);
            syncValidity();
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            closeList();
        }

        // Buka ke atas kalau ruang di bawah kotak kurang dan ruang di atas lebih lega.
        function placeList() {
            const r = input.getBoundingClientRect();
            const below = window.innerHeight - r.bottom;
            const above = r.top;
            const flip = below < 300 && above > below;
            LIST_BELOW.forEach(function (c) { list.classList.toggle(c, !flip); });
            LIST_ABOVE.forEach(function (c) { list.classList.toggle(c, flip); });
            list.style.transformOrigin = flip ? 'bottom' : 'top';
        }

        // filterText kosong = tampilkan SEMUA opsi. Filter cuma dikirim dari ketikan user.
        function openList(filterText) {
            if (select.disabled) return;
            const wasHidden = list.classList.contains('hidden');
            renderList(filterText || '');
            placeList();
            list.classList.remove('hidden');
            chevron.classList.add('rotate-180');
            iconWrap.classList.add('text-blue-500');
            iconWrap.classList.remove('text-slate-400');

            if (wasHidden) {
                // ulang animasi muncul hanya saat daftar baru dibuka, bukan tiap ketikan
                list.classList.remove('ss-pop');
                void list.offsetWidth;
                list.classList.add('ss-pop');
            }
            if (highlighted >= 0) setHighlight(highlighted, true);
        }

        function closeList() {
            list.classList.add('hidden');
            chevron.classList.remove('rotate-180');
            iconWrap.classList.remove('text-blue-500');
            iconWrap.classList.add('text-slate-400');
        }

        // Sinkronkan kotak teks dengan select aslinya: dipanggil pas init dan tiap
        // select berubah dari luar (mis. Kab/Kota diisi ulang pas Provinsi diganti).
        function refreshFromSelect() {
            const current = select.selectedOptions[0];
            // opsi value="" cuma ditampilkan sebagai teks kalau memang boleh dipilih (allow-empty)
            const showCurrent = current && (current.value !== '' || (allowEmpty && !current.disabled));
            const label = showCurrent ? labelOf(current) : '';

            // jangan timpa teks yang lagi diketik user
            if (document.activeElement !== input || select.disabled) {
                input.value = label;
            }

            input.disabled = select.disabled;
            syncValidity();
            if (select.disabled) {
                input.placeholder = current ? labelOf(current) : 'Tidak tersedia';
                closeList();
            } else {
                input.placeholder = select.dataset.placeholder || 'Cari & pilih...';
            }
        }

        input.addEventListener('focus', function () {
            if (select.disabled) return;
            input.select();   // teks ke-block, jadi ngetik langsung nimpa
            openList('');     // semua opsi, bukan difilter label terpilih
        });

        // klik pas sudah fokus tapi list tertutup (habis pilih / Escape)
        input.addEventListener('click', function () {
            if (select.disabled || !list.classList.contains('hidden')) return;
            input.select();
            openList('');
        });

        // filter hanya dari ketikan user
        input.addEventListener('input', function () {
            if (allowCustom) commitText();
            openList(input.value);
        });

        input.addEventListener('blur', function () {
            setTimeout(function () {
                if (allowCustom) commitText(); // teks ketikan dipakai apa adanya
                refreshFromSelect(); // kalau ditutup tanpa milih, balik ke label terpilih
                closeList();
            }, 120);
        });

        input.addEventListener('keydown', function (e) {
            if (select.disabled) return;
            const isClosed = list.classList.contains('hidden');

            if (isClosed && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                e.preventDefault();
                openList('');
                return;
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                setHighlight(Math.min(highlighted + 1, itemEls().length - 1), true);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setHighlight(Math.max(highlighted - 1, 0), true);
            } else if (e.key === 'Enter') {
                if (isClosed) return;
                e.preventDefault(); // list terbuka: Enter jangan submit form
                const items = itemEls();
                if (highlighted >= 0 && items[highlighted]) {
                    const val = items[highlighted].dataset.value;
                    const opt = liveOptions().find(function (o) { return o.value === val; });
                    if (opt) pick(opt);
                } else if (allowCustom) {
                    commitText(); // tidak ada saran yang dipilih: pakai teks yang diketik
                    closeList();
                }
            } else if (e.key === 'Escape') {
                closeList();
                refreshFromSelect();
            }
        });

        // Klik di luar menutup daftar. Listener dilepas sendiri kalau wrapper sudah
        // dibuang dari DOM (mis. baris "Tujuan tambahan" dihapus), biar tidak menumpuk.
        function onDocClick(e) {
            if (!wrapper.isConnected) {
                document.removeEventListener('click', onDocClick);
                return;
            }
            if (!wrapper.contains(e.target)) closeList();
        }
        document.addEventListener('click', onDocClick);

        // Pantau perubahan select aslinya (opsi diganti / disabled berubah).
        const observer = new MutationObserver(function () {
            if (!wrapper.isConnected && !select.isConnected) {
                observer.disconnect();
                return;
            }
            refreshFromSelect();
        });
        observer.observe(select, {
            attributes: true,
            attributeFilter: ['disabled'],
            childList: true,
            subtree: true,
        });

        // Kode lain yang set select.value lalu dispatch 'change' ikut tersinkron
        select.addEventListener('change', refreshFromSelect);

        refreshFromSelect();

        select.classList.add('hidden');
        originalParent.insertBefore(wrapper, select);
        wrapper.appendChild(input);
        wrapper.appendChild(iconWrap);
        wrapper.appendChild(list);
        wrapper.appendChild(select);
    }

    // expose global, buat jaga-jaga kalau ada yang mau dipanggil manual
    window.enhanceSearchable = enhanceSearchable;

    function initAll(root) {
        (root || document).querySelectorAll('select.js-searchable').forEach(enhanceSearchable);
    }

    // Select js-searchable yang ditambahkan belakangan (mis. baris "Tujuan tambahan")
    // otomatis di-enhance. Isi <template> tidak ikut karena belum ada di DOM aktif.
    function watchNewSelects() {
        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (n) {
                    if (n.nodeType !== 1) return;
                    if (n.matches && n.matches('select.js-searchable')) enhanceSearchable(n);
                    if (n.querySelectorAll) initAll(n);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    function start() {
        initAll();
        watchNewSelects();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();