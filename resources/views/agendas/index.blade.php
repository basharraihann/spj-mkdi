<x-app-layout title="Agenda">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Daftar Agenda Perjalanan Dinas</h2>
    </x-slot>

    {{-- Responsif: di bawah 1024px tabel berubah jadi kartu bertumpuk.
    Di desktop (>=1024px) tampilan tabel tetap seperti semula. --}}
    <style>
        @media (max-width: 1023px) {

            .agenda-table,
            .agenda-table tbody {
                display: block;
                width: 100%;
            }

            .agenda-table thead,
            .agenda-table colgroup {
                display: none;
            }

            /* Baris utama = satu kartu */
            .agenda-table tr.js-agenda-toggle:not(.hidden),
            .agenda-table tr.js-gabungan-toggle {
                display: block;
                padding: .75rem 1rem;
            }

            .agenda-table tr.js-agenda-toggle>td,
            .agenda-table tr.js-gabungan-toggle>td {
                display: block;
                padding: .2rem 0;
                text-align: left;
            }

            /* Nomor + chevron dalam satu baris */
            .agenda-table td.js-agenda-number {
                display: flex;
                align-items: center;
                justify-content: space-between;
            }

            .agenda-table .js-agenda-number-text {
                font-size: 11px;
                font-weight: 600;
            }

            .agenda-table .js-agenda-number-text::before {
                content: "No. ";
            }

            .agenda-table .js-toggle-chevron {
                margin: 0;
                height: 1rem;
                width: 1rem;
            }

            /* Sel berlabel: label kiri, nilai kanan */
            .agenda-table td[data-label] {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                text-align: right;
            }

            .agenda-table td[data-label]::before {
                content: attr(data-label);
                font-size: 10px;
                font-weight: 600;
                letter-spacing: .05em;
                text-transform: uppercase;
                color: #9ca3af;
            }

            .agenda-table td[data-label]>div {
                width: 50%;
            }

            /* Kolom aksi: tombol berdampingan */
            .agenda-table tr.js-agenda-toggle>td.js-no-toggle,
            .agenda-table tr.js-gabungan-toggle>td.js-no-toggle {
                padding-top: .5rem;
            }

            .agenda-table td.js-no-toggle>div {
                flex-direction: row;
                gap: .5rem;
            }

            .agenda-table td.js-no-toggle>div>* {
                flex: 1 1 0%;
            }

            /* Anggota kumpulan memo gabungan Jakarta: menjorok dengan garis ungu */
            .agenda-table tr.js-anggota-gabungan:not(.hidden) {
                margin-left: .75rem;
                border-left: 3px solid #c7d2fe;
            }

            /* Baris detail */
            .agenda-table tr.js-agenda-detail.hidden {
                display: none;
            }
            .agenda-table tr.js-agenda-detail:not(.hidden) {
                display: block;
            }

            .agenda-table tr.js-agenda-detail>td:first-child {
                display: none;
            }

            .agenda-table tr.js-agenda-detail>td {
                display: block;
                padding: .75rem 1rem 1rem;
            }
        }
    </style>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Kartu utama: judul + search bar + tabel --}}
            <div class="bg-white shadow-sm rounded-2xl border border-gray-100 p-4 sm:p-6 space-y-6">

                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div class="min-w-0">
                        <h3 class="text-lg font-bold text-gray-800">Agenda</h3>
                        <p class="text-sm text-gray-400">Semua agenda perjalanan dinas ada di sini, lengkap dengan rincian biaya dan dokumennya.</p>
                    </div>
                    <span
                        class="text-xs font-semibold text-gray-400 bg-gray-50 border border-gray-100 rounded-full px-3 py-1.5">
                        <span id="agenda-visible-count">{{ $agendas->count() }}</span> dari {{ $agendas->count() }}
                        agenda
                    </span>
                </div>

                {{-- Search & filter bar: instan, tanpa reload --}}
                <div class="flex flex-wrap items-end gap-3">
                    <div class="flex flex-col gap-1 w-full sm:w-auto">
                        <label class="text-xs font-semibold text-gray-500">Uraian Kegiatan</label>
                        <input type="text" id="agenda-filter-q" autocomplete="off"
                            placeholder="Ketik uraian kegiatan..."
                            class="border border-gray-200 rounded-lg px-3.5 py-2 text-sm w-full sm:w-52 focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none transition">
                    </div>

                    <div class="flex flex-col gap-1 w-full sm:w-auto">
                        <label class="text-xs font-semibold text-gray-500">Tujuan</label>
                        <input type="text" id="agenda-filter-tujuan" autocomplete="off" placeholder="Ketik tujuan..."
                            class="border border-gray-200 rounded-lg px-3.5 py-2 text-sm w-full sm:w-48 focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none transition">
                    </div>

                    <div class="flex flex-col gap-1 flex-1 sm:flex-none">
                        <label class="text-xs font-semibold text-gray-500">Bulan</label>
                        @php
                            $namaBulan = [
                                1 => 'Januari',
                                2 => 'Februari',
                                3 => 'Maret',
                                4 => 'April',
                                5 => 'Mei',
                                6 => 'Juni',
                                7 => 'Juli',
                                8 => 'Agustus',
                                9 => 'September',
                                10 => 'Oktober',
                                11 => 'November',
                                12 => 'Desember',
                            ];
                        @endphp
                        <select id="agenda-filter-bulan"
                            class="border border-gray-200 rounded-lg px-3.5 py-2 text-sm w-full sm:w-40 focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none transition">
                            <option value="">Semua Bulan</option>
                            @foreach ($namaBulan as $num => $label)
                                <option value="{{ $num }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="button" id="agenda-filter-reset"
                        class="text-sm text-gray-400 hover:text-gray-600 transition px-1 py-2 sm:py-0">
                        Reset
                    </button>

                    <div class="hidden sm:block flex-1"></div>

                    <div class="relative w-full sm:w-auto" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape.window="buka = false">
                        <button type="button" @click="buka = !buka"
                            class="inline-flex h-9 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-blue-700 bg-blue-700 px-4 text-sm font-medium text-white transition-colors hover:border-blue-800 hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-1 sm:w-auto">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                            <span>Agenda Baru</span>
                            <svg class="h-3.5 w-3.5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </button>
                        <div x-show="buka" x-cloak x-transition.origin.top.right
                            class="absolute right-0 z-40 mt-1.5 w-full sm:w-72 rounded-xl border border-gray-100 bg-white p-1.5 shadow-lg">
                            <a href="{{ route('agendas.create', ['jenis' => 'luar_kota']) }}" class="block rounded-lg px-3 py-2 no-underline hover:bg-gray-50">
                                <span class="block text-sm font-semibold text-gray-700">Luar Kota</span>
                                <span class="block text-xs text-gray-400">Memo & nominatif sendiri per agenda</span>
                            </a>
                            <a href="{{ route('agendas.create', ['jenis' => 'jakarta']) }}" class="block rounded-lg px-3 py-2 no-underline hover:bg-gray-50">
                                <span class="block text-sm font-semibold text-gray-700">Dalam Kota (Jakarta)</span>
                                <span class="block text-xs text-gray-400">Bisa digabung ke memo Jakarta yang masih terbuka</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Tabel (desktop) / kartu (HP & tablet) --}}
                <div class="border border-gray-100 rounded-xl overflow-hidden">
                    <table class="agenda-table w-full text-sm table-fixed">
                        <colgroup>
                            <col class="w-8">
                            <col>
                            <col class="w-36">
                            <col class="w-32">
                            <col class="w-24">
                            <col class="w-24">
                            <col class="w-24">
                            <col class="w-20">
                        </colgroup>
                        <thead>
                            <tr class="bg-gray-50 text-[10px] uppercase tracking-wide text-gray-400">
                                <th class="text-center px-2 py-3 font-semibold">No</th>
                                <th class="text-left px-3 py-3 font-semibold">Uraian Kegiatan</th>
                                <th class="text-left px-3 py-3 font-semibold">Tujuan / Kota</th>
                                <th class="text-left px-3 py-3 font-semibold">Tanggal</th>
                                <th class="text-right px-3 py-3 font-semibold">Biaya ASN</th>
                                <th class="text-right px-3 py-3 font-semibold">Biaya Non-ASN</th>
                                <th class="text-center px-3 py-3 font-semibold">Dokumen</th>
                                <th class="text-center px-3 py-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="agenda-table-body">
                            @forelse ($barisIndex as $i => $item)
                                @if ($item['anggota'])
                                    @php
                                        $induk = $item['agenda'];
                                        $anggota = $item['anggota'];
                                        $mulaiG = $anggota->min('tanggal_mulai');
                                        $selesaiG = $anggota->max('tanggal_selesai');
                                        $searchG = strtolower($anggota->map(fn($a) => $a->uraian_kegiatan . ' ' . $a->tujuan . ' ' . $a->kota_tujuan)->implode(' ') . ' gabungan jakarta');
                                        $tujuanG = strtolower($anggota->map(fn($a) => $a->tujuan . ' ' . $a->kota_tujuan)->implode(' '));
                                        $bulanG = $anggota->map(fn($a) => $a->tanggal_mulai->format('n'))->unique()->implode(',');
                                        $memoG = collect([$induk->nomor_memo_pns, $induk->nomor_memo_non_pns])->filter()->implode(' / ');
                                    @endphp
                                    {{-- KUMPULAN memo gabungan Jakarta: klik untuk lihat agenda di dalamnya --}}
                                    <tr class="js-agenda-row js-agenda-top js-gabungan-toggle bg-indigo-50/40 hover:bg-indigo-50/70 transition align-top cursor-pointer"
                                        data-search="{{ $searchG }}" data-tujuan="{{ $tujuanG }}" data-bulan="{{ $bulanG }}"
                                        data-gabungan-id="{{ $induk->id }}">
                                        <td class="px-2 py-3 text-center text-gray-400 tabular-nums js-agenda-number">
                                            <div class="js-agenda-number-text">{{ $i + 1 }}</div>
                                            <svg class="js-toggle-chevron h-3 w-3 mx-auto mt-1 text-indigo-300 transition-all duration-200"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-semibold text-white">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" /></svg>
                                                Memo Gabungan Jakarta · {{ $anggota->count() }} agenda
                                            </span>
                                            @if ($induk->jakarta_dikunci_at)
                                                <span class="mb-1 ml-1 inline-flex rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Ditutup</span>
                                            @endif
                                            <span class="block font-semibold text-gray-800 line-clamp-2 break-words">{{ $induk->uraian_kegiatan }}</span>
                                            <span class="block text-xs text-gray-400">
                                                {{ $memoG ? 'Memo ' . $memoG : 'Nomor memo belum diisi' }} · klik untuk lihat agendanya
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-gray-500">
                                            <div class="font-medium text-gray-700 truncate">{{ $induk->tujuan }}</div>
                                            <div class="text-xs text-gray-400 truncate">{{ $induk->kota_tujuan ?: '—' }}</div>
                                        </td>
                                        <td class="px-3 py-3 text-gray-500 text-xs leading-snug">
                                            {{ $mulaiG?->translatedFormat('d M Y') }}
                                            <span class="text-gray-300">–</span>
                                            {{ $selesaiG?->translatedFormat('d M Y') }}
                                        </td>
                                        <td data-label="Biaya ASN" class="px-3 py-3 text-right tabular-nums text-xs leading-snug font-semibold {{ $induk->biaya_asn == 0 ? 'text-gray-300' : 'text-indigo-800' }}">
                                            Rp {{ number_format($induk->biaya_asn, 0, ',', '.') }}
                                        </td>
                                        <td data-label="Biaya Non-ASN" class="px-3 py-3 text-right tabular-nums text-xs leading-snug font-semibold {{ $induk->biaya_non_asn == 0 ? 'text-gray-300' : 'text-indigo-800' }}">
                                            Rp {{ number_format($induk->biaya_non_asn, 0, ',', '.') }}
                                        </td>
                                        <td data-label="Dokumen" class="px-3 py-3 text-center text-[11px] font-semibold text-indigo-700">
                                            {{ $anggota->count() }} agenda
                                        </td>
                                        <td class="px-2 py-3 js-no-toggle">
                                            <div class="flex flex-col items-center justify-center gap-1.5">
                                                <x-tombol-aksi jenis="lihat" :href="route('agendas.jakarta.gabungan', $induk)" class="w-full" title="Lihat memo gabungan" />
                                            </div>
                                        </td>
                                    </tr>
                                    @foreach ($anggota as $j => $agenda)
                                        @include('agendas.partials.index-row', ['agenda' => $agenda, 'nomor' => ($i + 1) . '.' . ($j + 1), 'anggotaDari' => $induk->id])
                                    @endforeach
                                @else
                                    @include('agendas.partials.index-row', ['agenda' => $item['agenda'], 'nomor' => $i + 1, 'anggotaDari' => null])
                                @endif
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-14 text-center text-gray-400">
                                        <div class="flex flex-col items-center gap-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-300"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span>Belum ada agenda nih. Yuk, bikin yang pertama!</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div id="agenda-no-result" class="hidden px-5 py-14 text-center text-gray-400">
                        <div class="flex flex-col items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-300" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Belum ada agenda yang cocok. Coba ubah filternya, ya.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Semua interaksi (toggle buka/tutup + search) pakai vanilla JS,
    sengaja TIDAK pakai Alpine.js supaya tidak tergantung apakah
    Alpine sudah ter-load di layout project ini atau belum. --}}
    <script>
        (function () {
            const qInput = document.getElementById('agenda-filter-q');
            const tujuanInput = document.getElementById('agenda-filter-tujuan');
            const bulanSelect = document.getElementById('agenda-filter-bulan');
            const resetBtn = document.getElementById('agenda-filter-reset');
            const noResult = document.getElementById('agenda-no-result');
            const tableBody = document.getElementById('agenda-table-body');
            const visibleCountEl = document.getElementById('agenda-visible-count');

            const mainRows = Array.from(document.querySelectorAll('.js-agenda-toggle'));
            // Baris tingkat atas (agenda biasa + kumpulan memo gabungan Jakarta) yang dihitung & difilter
            const topRows = Array.from(document.querySelectorAll('.js-agenda-top'));
            if (topRows.length === 0) return; // belum ada data sama sekali

            // ------- Kumpulan memo gabungan Jakarta: buka/tutup daftar agendanya -------
            function anggotaDari(id) {
                return Array.from(document.querySelectorAll('[data-gabungan="' + id + '"]'));
            }

            function setGabungan(row, open) {
                const chevron = row.querySelector('.js-toggle-chevron');
                anggotaDari(row.dataset.gabunganId).forEach(function (r) {
                    if (r.classList.contains('js-agenda-detail')) {
                        r.classList.add('hidden'); // detail anggota tetap tertutup
                    } else {
                        r.classList.toggle('hidden', !open);
                        if (!open) setOpen(r, false);
                    }
                });
                if (chevron) {
                    chevron.classList.toggle('rotate-90', open);
                    chevron.classList.toggle('text-indigo-600', open);
                    chevron.classList.toggle('text-indigo-300', !open);
                }
                row.dataset.open = open ? '1' : '0';
            }

            document.querySelectorAll('.js-gabungan-toggle').forEach(function (row) {
                row.addEventListener('click', function (e) {
                    if (e.target.closest('.js-no-toggle')) return;
                    setGabungan(row, row.dataset.open !== '1');
                });
            });

            // ------- Toggle buka/tutup baris detail -------
            function setOpen(row, open) {
                const detailRow = row.nextElementSibling;
                const chevron = row.querySelector('.js-toggle-chevron');

                if (detailRow && detailRow.classList.contains('js-agenda-detail')) {
                    detailRow.classList.toggle('hidden', !open);
                }
                if (!row.classList.contains('js-anggota-gabungan')) {
                    row.classList.toggle('bg-blue-50/50', open);
                    row.classList.toggle('bg-white', !open);
                }
                if (chevron) {
                    chevron.classList.toggle('rotate-90', open);
                    chevron.classList.toggle('text-blue-500', open);
                    chevron.classList.toggle('text-gray-300', !open);
                }

                row.dataset.open = open ? '1' : '0';
            }

            mainRows.forEach(function (row) {
                row.addEventListener('click', function (e) {
                    // Jangan toggle kalau yang diklik ada di dalam kolom Aksi
                    if (e.target.closest('.js-no-toggle')) return;
                    const isOpen = row.dataset.open === '1';
                    setOpen(row, !isOpen);
                });
            });

            // ------- Search & filter instan -------
            function applyFilter() {
                const q = qInput.value.trim().toLowerCase();
                const tujuan = tujuanInput.value.trim().toLowerCase();
                const bulan = bulanSelect.value;

                let visibleCount = 0;

                topRows.forEach(function (row) {
                    const matchQ = q === '' || row.dataset.search.includes(q);
                    const matchTujuan = tujuan === '' || row.dataset.tujuan.includes(tujuan);
                    const matchBulan = bulan === '' || row.dataset.bulan.split(',').includes(bulan);

                    const visible = matchQ && matchTujuan && matchBulan;
                    row.style.display = visible ? '' : 'none';

                    // Kumpulan gabungan: anggota ikut tampil/sembunyi bersama kumpulannya
                    if (row.dataset.gabunganId) {
                        anggotaDari(row.dataset.gabunganId).forEach(function (r) { r.style.display = visible ? '' : 'none'; });
                        if (!visible) setGabungan(row, false);
                    }

                    // Kalau baris utama disembunyikan filter, tutup & sembunyikan juga
                    // baris detailnya biar gak "nyangkut" kebuka.
                    const detailRow = row.nextElementSibling;
                    if (detailRow && detailRow.classList.contains('js-agenda-detail')) {
                        detailRow.style.display = visible ? '' : 'none';
                        if (!visible) setOpen(row, false);
                    }

                    if (visible) {
                        visibleCount++;
                        const numberCell = row.querySelector('.js-agenda-number-text');
                        if (numberCell) numberCell.textContent = visibleCount;
                    }
                });

                if (visibleCountEl) visibleCountEl.textContent = visibleCount;
                if (noResult) noResult.classList.toggle('hidden', visibleCount > 0);
                if (tableBody) tableBody.style.display = visibleCount > 0 ? '' : 'none';
            }

            qInput.addEventListener('input', applyFilter);
            tujuanInput.addEventListener('input', applyFilter);
            bulanSelect.addEventListener('change', applyFilter);

            resetBtn.addEventListener('click', function () {
                qInput.value = '';
                tujuanInput.value = '';
                bulanSelect.value = '';
                applyFilter();
            });
        })();
    </script>
</x-app-layout>