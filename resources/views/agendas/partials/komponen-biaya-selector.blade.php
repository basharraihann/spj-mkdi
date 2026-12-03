{{--
Selector "Komponen Biaya" + "Jenis Uang Harian" (versi modern).
Letak file: resources/views/agendas/partials/komponen-biaya-selector.blade.php
Dipanggil dari agendas/peserta.blade.php dengan ['agenda' => $agenda].

Kontrak dengan halaman induk TIDAK berubah:
- name input: komponen_biaya[] dan jenis_uang_harian[] (value sama)
- id: kb-selector, kb-uh, kb-count, kb-clear
- event 'change' tetap di-dispatch, jadi JS di peserta.blade.php tidak perlu diubah.
--}}
@php
    $kbGroups = [
        'Transportasi' => [
            'desc' => 'Perjalanan menuju dan selama di lokasi',
            'icon' => 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12',
            'items' => [
                'tiket' => 'Tiket',
                'dukungan_transportasi' => 'Dukungan Transportasi',
                'transportasi_darat' => 'Transportasi Darat',
                'transportasi_lokal' => 'Transportasi Lokal',
                'peng_riil' => 'Peng. Riil',
            ],
        ],
        'Akomodasi' => [
            'desc' => 'Penginapan selama kegiatan',
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            'items' => [
                'hotel' => 'Hotel',
                'penginapan_30' => 'Penginapan 30%',
            ],
        ],
        'Uang Harian & Lainnya' => [
            'desc' => 'Uang harian dan biaya representasi',
            'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
            'items' => [
                'lumpsum' => 'Uang Harian (Lumpsum)',
                'representatif' => 'Representatif',
            ],
        ],
    ];

    $uhOptions = [
        'uh_biasa' => 'UH Biasa',
        'uh_biasa_60' => 'UH Biasa 60%',
        'uh_fullday' => 'UH Fullday',
        'uh_fullboard' => 'UH FullBoard',
    ];

    $kbSelected = (array) old('komponen_biaya', $agenda->komponen_biaya ?? []);
    $kbSelectedUh = (array) old('jenis_uang_harian', $agenda->jenis_uang_harian ?? []);
@endphp

<style>
    #kb-selector {
        --kb-accent: #2563eb;
        --kb-accent-soft: #eff6ff;
        --kb-accent-ink: #1d4ed8;
        --kb-line: #e2e8f0;
        --kb-muted: #64748b;
        --kb-ink: #0f172a;
    }

    /* ---------- Chip ---------- */
    .kb-chip {
        position: relative;
        display: inline-flex;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
    }

    .kb-chip input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .kb-chip-body {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        min-height: 2.5rem;
        padding: .5rem .875rem .5rem .625rem;
        border: 1px solid var(--kb-line);
        border-radius: .625rem;
        background: #fff;
        color: #334155;
        font-size: .875rem;
        line-height: 1.2;
        box-shadow: 0 1px 1px rgb(15 23 42 / .03);
        transition: background-color .15s, border-color .15s, color .15s, box-shadow .15s;
    }

    .kb-chip:hover .kb-chip-body {
        border-color: #94a3b8;
        background: #f8fafc;
    }

    .kb-chip input:focus-visible+.kb-chip-body {
        outline: 2px solid var(--kb-accent);
        outline-offset: 2px;
    }

    .kb-chip input:checked+.kb-chip-body {
        background: var(--kb-accent-soft);
        border-color: var(--kb-accent);
        color: var(--kb-accent-ink);
        font-weight: 500;
        box-shadow: 0 0 0 1px var(--kb-accent) inset;
    }

    /* Kotak centang */
    .kb-box {
        display: grid;
        place-items: center;
        flex: none;
        width: 1.125rem;
        height: 1.125rem;
        border: 1.5px solid #cbd5e1;
        border-radius: .3125rem;
        background: #fff;
        transition: background-color .15s, border-color .15s;
    }

    .kb-box svg {
        width: .75rem;
        height: .75rem;
        color: #fff;
        opacity: 0;
        transform: scale(.6);
        transition: opacity .15s, transform .15s;
    }

    .kb-chip input:checked+.kb-chip-body .kb-box {
        background: var(--kb-accent);
        border-color: var(--kb-accent);
    }

    .kb-chip input:checked+.kb-chip-body .kb-box svg {
        opacity: 1;
        transform: scale(1);
    }

    /* ---------- Grup ---------- */
    .kb-group-count {
        font-variant-numeric: tabular-nums;
        transition: background-color .15s, color .15s;
    }

    .kb-group-count.kb-has {
        background: var(--kb-accent-soft);
        color: var(--kb-accent-ink);
    }

    /* ---------- Jenis UH: hanya relevan kalau Lumpsum dicentang ---------- */
    #kb-uh .kb-uh-panel {
        transition: opacity .2s, background-color .2s;
    }

    #kb-uh.kb-off .kb-uh-panel {
        opacity: .6;
        background: #f8fafc;
    }

    #kb-uh .kb-uh-hint {
        display: none;
    }

    #kb-uh.kb-off .kb-uh-hint {
        display: flex;
    }

    #kb-uh:not(.kb-off) .kb-uh-status {
        display: inline-flex;
    }

    #kb-uh .kb-uh-status {
        display: none;
    }

    @media (prefers-reduced-motion: reduce) {

        .kb-chip-body,
        .kb-box,
        .kb-box svg,
        .kb-group-count,
        #kb-uh .kb-uh-panel {
            transition: none;
        }
    }
</style>

<div id="kb-selector" class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-hidden">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 px-5 sm:px-6 py-4 border-b border-slate-200 bg-slate-50/60">
        <div class="min-w-0">
            <div class="flex items-center gap-2.5">
                <h3 class="text-base font-semibold text-slate-900 tracking-tight">Komponen biaya</h3>
                <span id="kb-count"
                    class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-xs font-medium tabular-nums ring-1 ring-inset ring-blue-100">
                    0 dipilih
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                Pilih komponen yang berlaku untuk agenda ini. Kolom di tabel peserta akan menyesuaikan.
            </p>
        </div>

        <button type="button" id="kb-clear"
            class="shrink-0 inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-red-600 hover:bg-red-50 px-3 py-1.5 rounded-lg border border-slate-200 hover:border-red-200 bg-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
            </svg>
            Kosongkan
        </button>
    </div>

    @error('komponen_biaya')
        <div class="mx-5 sm:mx-6 mt-4 flex items-start gap-2 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-3 py-2"
            role="alert">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            {{ $message }}
        </div>
    @enderror

    {{-- Grup komponen --}}
    <div class="divide-y divide-slate-100">
        @foreach ($kbGroups as $title => $group)
            <section class="kb-group grid gap-3 md:grid-cols-[13rem_1fr] md:gap-6 px-5 sm:px-6 py-4">
                <div class="flex items-start gap-3">
                    <span
                        class="grid place-items-center h-9 w-9 shrink-0 rounded-lg bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-[1.125rem] w-[1.125rem]" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $group['icon'] }}" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-semibold text-slate-900">{{ $title }}</h4>
                            <span
                                class="kb-group-count inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[11px] font-medium">
                                0/{{ count($group['items']) }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5 leading-snug">{{ $group['desc'] }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 content-start">
                    @foreach ($group['items'] as $value => $label)
                        <label class="kb-chip">
                            <input type="checkbox" name="komponen_biaya[]" value="{{ $value }}" @checked(in_array($value, $kbSelected))>
                            <span class="kb-chip-body">
                                <span class="kb-box" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="3.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- Jenis Uang Harian --}}
    <div id="kb-uh" class="px-5 sm:px-6 pb-5 pt-1">
        <div class="kb-uh-panel rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 mb-3">
                <h4 class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Jenis uang harian
                </h4>

                <span class="kb-uh-status items-center gap-1 text-xs font-medium text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Lumpsum aktif
                </span>
                <span class="kb-uh-hint items-center gap-1 text-xs text-amber-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    Aktif setelah “Uang Harian (Lumpsum)” dipilih. Memilih jenis di sini akan mencentangnya otomatis.
                </span>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($uhOptions as $value => $label)
                    <label class="kb-chip">
                        <input type="checkbox" name="jenis_uang_harian[]" value="{{ $value }}" @checked(in_array($value, $kbSelectedUh))>
                        <span class="kb-chip-body">
                            <span class="kb-box" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            {{ $label }}
                        </span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const root = document.getElementById('kb-selector');
        if (!root) return;

        const komponen = root.querySelectorAll('input[name="komponen_biaya[]"]');
        const uh = root.querySelectorAll('input[name="jenis_uang_harian[]"]');
        const lumpsum = root.querySelector('input[name="komponen_biaya[]"][value="lumpsum"]');
        const uhBox = document.getElementById('kb-uh');
        const countEl = document.getElementById('kb-count');
        const groups = root.querySelectorAll('.kb-group');

        function refresh() {
            const n = root.querySelectorAll('input[name="komponen_biaya[]"]:checked').length;
            countEl.textContent = n + ' dipilih';

            groups.forEach(function (g) {
                const all = g.querySelectorAll('input[name="komponen_biaya[]"]');
                const on = g.querySelectorAll('input[name="komponen_biaya[]"]:checked').length;
                const badge = g.querySelector('.kb-group-count');
                badge.textContent = on + '/' + all.length;
                badge.classList.toggle('kb-has', on > 0);
            });

            if (uhBox && lumpsum) uhBox.classList.toggle('kb-off', !lumpsum.checked);
        }

        komponen.forEach(function (cb) {
            cb.addEventListener('change', refresh);
        });

        // Memilih jenis UH otomatis mencentang "Uang Harian (Lumpsum)"
        uh.forEach(function (cb) {
            cb.addEventListener('change', function () {
                if (cb.checked && lumpsum && !lumpsum.checked) {
                    lumpsum.checked = true;
                    lumpsum.dispatchEvent(new Event('change', { bubbles: true }));
                }
                refresh();
            });
        });

        // Kosongkan semua komponen (kolom di tabel ikut tersembunyi lewat event change)
        document.getElementById('kb-clear').addEventListener('click', function () {
            komponen.forEach(function (cb) {
                if (cb.checked) {
                    cb.checked = false;
                    cb.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            refresh();
        });

        refresh();
    })();
</script>