<x-app-layout title="Peserta">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight break-words">
            Rincian Biaya
        </h2>
    </x-slot>

    {{-- Responsif: tabel input biaya lebarnya banyak, jadi di bawah 1024px (lg) tabel bisa
    digeser ke samping dan kolom Nama dikunci (sticky) di kiri.
    Di desktop (>=1024px) tampilan tetap seperti semula. Semua styling pakai Tailwind. --}}

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @include('agendas.partials.stepper', ['step' => 2, 'agenda' => $agenda])

            @php
                // ================== Semua komponen biaya & jenis UH yang mungkin ada ==================
                // Pemilihan komponen dilakukan di halaman ini (chip di atas tabel).
                // SEMUA kolom di-render sekali di HTML, lalu JS yang munculkan/sembunyikan
                // sesuai chip yang dicentang — supaya nominal yang sudah diisi tidak hilang.
                $komponenOptions = [
                    'tiket' => 'Tiket',
                    'dukungan_transportasi' => 'Dukungan Transportasi',
                    'transportasi_darat' => 'Transportasi Darat',
                    'transportasi_lokal' => 'Transportasi Lokal',
                    'peng_riil' => 'Peng. Riil',
                    'hotel' => 'Hotel',
                    'penginapan_30' => 'Penginapan 30%',
                    'lumpsum' => 'Uang Harian (Lumpsum)',
                    'representatif' => 'Representatif',
                ];

                $uhFieldMap = [
                    'uh_biasa' => ['hari' => 'hari_dinas_biasa', 'rate' => 'rate_dinas_biasa', 'label' => 'Biasa'],
                    'uh_biasa_60' => ['hari' => 'hari_biasa_60', 'rate' => 'rate_biasa_60', 'label' => 'Biasa 60%'],
                    'uh_fullday' => ['hari' => 'hari_fullday', 'rate' => 'rate_fullday', 'label' => 'Fullday'],
                    'uh_fullboard' => ['hari' => 'hari_fullboard', 'rate' => 'rate_fullboard', 'label' => 'FullBoard'],
                ];

                // Kolom "simple" = semua komponen selain lumpsum, satu input per kolom.
                $simpleKomponen = collect($komponenOptions)->except('lumpsum')->all();

                $selectedKomponen = old('komponen_biaya', $agenda->komponen_biaya ?? []);
                $selectedUh = old('jenis_uang_harian', $agenda->jenis_uang_harian ?? []);

                // Lookup cepat id -> nama tujuan buat label di popup Peng. Riil
                $pengRiilRateNameById = $pengRiilRates->flatten()->pluck('tujuan', 'id');

                // Rate UH dipatok dari SBM sesuai provinsi tujuan agenda.
                $uhRates = [
                    'uh_biasa' => (int) ($sbmRate->uh_biasa ?? 0),
                    'uh_biasa_60' => (int) ($sbmRate->uh_biasa_60 ?? 0),
                    'uh_fullday' => (int) ($sbmFlat->uh_fullday ?? 0),
                    'uh_fullboard' => (int) ($sbmFlat->uh_fullboard ?? 0),
                ];

                // helper: ambil nilai bersih sebagai integer
                $cleanNum = function ($v) {
                    if ($v === null || $v === '') {
                        return null;
                    }
                    $intPart = explode('.', (string) $v)[0];
                    $digits = preg_replace('/\D/', '', $intPart);
                    return $digits === '' ? null : (int) $digits;
                };

                // Rentang surat tugas (batas & default tanggal peserta)
                $agendaMulai = $agenda->tanggal_mulai->format('Y-m-d');
                $agendaSelesai = $agenda->tanggal_selesai->format('Y-m-d');

                // Multi-tujuan (satu ST ke beberapa daerah): peserta memilih tujuan mana yang diikuti dan
                // uang harian diisi per tujuan dengan rate SBM provinsi tujuan itu ($ratesPerLeg dari controller).
                $legsAgenda = $agenda->daftarTujuan();
                $multiTujuan = $legsAgenda->count() > 1;

                // Urutan sama kayak halaman Pegawai
                $pegawaiList = $pegawaiList->sort(function ($a, $b) {
                    $urutanA = $a->urutan ?? PHP_INT_MAX;
                    $urutanB = $b->urutan ?? PHP_INT_MAX;

                    return $urutanA <=> $urutanB
                        ?: $b->golongan_rank <=> $a->golongan_rank
                        ?: $a->nama <=> $b->nama;
                })->values();

                $pnsList = $pegawaiList->filter(fn($p) => ($p->status_kepegawaian ?? 'PNS') === 'PNS')->values();
                $nonPnsList = $pegawaiList->filter(fn($p) => ($p->status_kepegawaian ?? 'PNS') === 'Non PNS')->values();

                // Baris "Isi semua" tampil sekali (di grup teratas yang ada pesertanya)
                // kalau total peserta >= 2, dan berlaku untuk SEMUA peserta (PNS & Non PNS).
                $isiMassalGrup = $pnsList->isNotEmpty() ? 'pns' : 'nonpns';
                $tampilIsiMassal = $pegawaiList->count() > 1;

                // ================== Kumpulan class Tailwind yang dipakai berulang ==================
                // Lebar minimum kolom: di HP/tablet kolom diberi lebar tetap supaya tabel bisa digeser,
                // di desktop (lg) lebar mengikuti isi seperti semula.
                $colMin = 'min-w-[9rem] lg:min-w-0';
                $colMinTanggal = 'min-w-[14rem]';
                $colMinLumpsum = 'min-w-[13rem] lg:min-w-0';

                // Kolom Nama: dikunci (sticky) di kiri pada HP/tablet, normal di desktop.
                $firstColSticky = 'sticky left-0 z-[1] w-[8rem] min-w-[8rem] max-w-[8rem] shadow-[1px_0_0_#e2e8f0] lg:static lg:w-auto lg:min-w-0 lg:max-w-none lg:shadow-none';

                // Input tanggal (pengganti .tgl-card input[type=date])
                $dateInput = 'w-full min-w-0 bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-slate-700 transition hover:border-slate-300 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25 [&::-webkit-calendar-picker-indicator]:opacity-40 [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator:hover]:opacity-100';

                // Tombol & input di baris "Isi semua"
                $isiBtn = 'inline-flex items-center justify-center gap-1 w-full mt-1.5 px-2 py-1.5 rounded-md border text-[11px] font-medium leading-tight cursor-pointer transition-colors';
                $isiBtnWarna = 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50';
                $isiBtnGhostWarna = 'bg-transparent border-transparent text-slate-500 hover:bg-slate-100';
                $isiInput = 'w-full min-w-0 border border-blue-200 rounded-lg px-2 py-1.5 text-center text-xs bg-white focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25';
                // Class dinamis `bg-{{ $accent }}-50` tidak dikenali Tailwind di production. Pakai class utuh.
                $accents = [
                    'blue' => [
                        'head' => 'bg-blue-50/60',
                        'icon' => 'bg-blue-100 text-blue-600',
                        'pill' => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-100',
                        'link' => 'text-blue-600',
                        'hoverBtn' => 'hover:border-blue-400 hover:text-blue-600',
                        'hoverLink' => 'hover:text-blue-600',
                        'focus' => 'focus:border-blue-500 focus:ring-blue-500/25',
                    ],
                    'orange' => [
                        'head' => 'bg-orange-50/60',
                        'icon' => 'bg-orange-100 text-orange-600',
                        'pill' => 'bg-orange-50 text-orange-700 ring-1 ring-inset ring-orange-100',
                        'link' => 'text-orange-600',
                        'hoverBtn' => 'hover:border-orange-400 hover:text-orange-600',
                        'hoverLink' => 'hover:text-orange-600',
                        'focus' => 'focus:border-orange-500 focus:ring-orange-500/25',
                    ],
                ];

                $inputBase = 'border border-slate-200 bg-white rounded-lg text-center outline-none transition hover:border-slate-300 focus:ring-2';
            @endphp

            {{-- Ringkasan agenda --}}
            <div>
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="relative text-[11px] font-semibold uppercase tracking-[0.14em] text-blue-600">Agenda</p>
                    <h3 class="relative mt-1 line-clamp-2 text-base font-bold leading-snug text-slate-900">{{ $agenda->uraian_kegiatan }}</h3>
                    <dl class="relative mt-3 grid grid-cols-1 gap-2 text-xs sm:grid-cols-3">
                        <div class="rounded-xl bg-slate-50 px-3 py-2 ring-1 ring-inset ring-slate-100">
                            <dt class="text-slate-400">Tujuan</dt>
                            <dd class="mt-0.5 truncate font-semibold text-slate-800" title="{{ $agenda->tujuan }}">{{ $agenda->tujuan ?: '-' }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 ring-1 ring-inset ring-slate-100">
                            <dt class="text-slate-400">Tanggal</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $agenda->tanggal_mulai->translatedFormat('d M') }} – {{ $agenda->tanggal_selesai->translatedFormat('d M Y') }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 ring-1 ring-inset ring-slate-100">
                            <dt class="text-slate-400">Peserta</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $pnsList->count() }} PNS<span class="font-normal text-slate-400"> · </span>{{ $nonPnsList->count() }} Non PNS</dd>
                        </div>
                    </dl>
                </div>
            </div>

            @if ($errors->any())
                <div class="flex gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach (collect($errors->all())->unique() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($multiTujuan)
                <div class="flex gap-3 rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-3 text-sm text-blue-900">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    <p>
                        Agenda ini punya {{ $legsAgenda->count() }} tujuan: {{ $agenda->tujuanTanggalUntuk() }}.
                        Centang tujuan yang diikuti tiap peserta; uang harian diisi per tujuan memakai rate SBM provinsi tujuan itu.
                    </p>
                </div>
            @endif

            @if (!$sbmRate && in_array('lumpsum', $selectedKomponen))
                <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    <p>
                        Rate SBM untuk provinsi "<strong>{{ $agenda->tujuan }}</strong>" belum ada di master data.
                        Uang Harian sementara bernilai Rp 0 sampai datanya dilengkapi.
                    </p>
                </div>
            @endif

            @if ($pengRiilRates->isEmpty() && in_array('peng_riil', $selectedKomponen))
                <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    <p>
                        Master rate Peng. Riil (transportasi) belum di-seed. Opsi "SBM" di popup Peng. Riil belum ada
                        pilihannya, jadi isi manual (at cost) dulu.
                    </p>
                </div>
            @endif

            <form action="{{ route('agendas.peserta.store', $agenda) }}" method="POST" id="peserta-form">
                @csrf

                {{-- Komponen biaya untuk agenda ini — kolom di tabel bawah menyesuaikan
                secara langsung (tanpa reload) sesuai chip yang dicentang di sini --}}
                <div class="mb-3 flex items-start gap-3">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-blue-700 text-xs font-semibold text-white">1</span>
                    <div>
                        <h3 class="text-[15px] font-semibold leading-tight text-slate-900">Pilih komponen biaya</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Cuma komponen yang dicentang yang jadi kolom di tabel peserta.</p>
                    </div>
                </div>
                <div class="mb-8">
                    @include('agendas.partials.komponen-biaya-selector', ['agenda' => $agenda])
                </div>

                <div class="mb-3 flex items-start gap-3">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-blue-700 text-xs font-semibold text-white">2</span>
                    <div>
                        <h3 class="text-[15px] font-semibold leading-tight text-slate-900">Isi tanggal dan biaya tiap peserta</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Tulis nominal rupiah tanpa titik, ya. Subtotal per kelompok kami hitungkan otomatis.</p>
                    </div>
                </div>

                {{-- Info rentang surat tugas --}}
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600 shadow-sm">
                    <span class="inline-flex items-center gap-1.5 font-medium text-slate-900">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M5 11h14M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z" />
                        </svg>
                        Rentang surat tugas
                    </span>
                    <span class="rounded-md bg-blue-50 px-2 py-0.5 font-medium text-blue-700 ring-1 ring-inset ring-blue-100">
                        {{ $agenda->tanggal_mulai->translatedFormat('d M Y') }} – {{ $agenda->tanggal_selesai->translatedFormat('d M Y') }}
                    </span>
                    <span class="text-slate-500">Tanggal peserta boleh lebih pendek; jika tidak diubah, mengikuti rentang penuh.</span>
                </div>

                @foreach ([
                        ['key' => 'pns', 'label' => 'Pegawai PNS', 'list' => $pnsList, 'accent' => 'blue'],
                        ['key' => 'nonpns', 'label' => 'Pegawai Non PNS', 'list' => $nonPnsList, 'accent' => 'orange'],
                    ] as $group)
                        @php $ac = $accents[$group['accent']]; @endphp
                        <div class="bg-white shadow-sm rounded-2xl border border-slate-200 overflow-hidden mb-6 mt-6">
                            {{-- Header grup --}}
                            <div class="px-4 sm:px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 {{ $ac['head'] }}">
                                <div class="flex items-center gap-3">
                                    <span class="grid place-items-center h-9 w-9 rounded-xl {{ $ac['icon'] }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </span>
                                    <div>
                                        <h3 class="font-semibold text-slate-900 leading-tight">{{ $group['label'] }}</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $group['list']->count() }} orang</p>
                                    </div>
                                </div>
                                <span class="lg:hidden text-xs text-slate-400">Geser tabel ke samping →</span>
                            </div>

                            {{-- Pembungkus scroll horizontal (HP/tablet). Di desktop tidak ada efek. --}}
                            <div class="overflow-x-auto">
                                <table class="table-auto text-sm w-max min-w-full lg:w-full">
                                    <thead>
                                        <tr class="bg-slate-50 text-xs text-slate-600 border-b border-slate-200">
                                            <th class="px-3 py-3 text-left font-semibold bg-slate-50 lg:bg-transparent {{ $firstColSticky }}">Nama</th>
                                            <th class="px-2 py-3 text-center font-semibold {{ $colMinTanggal }}" data-col="tanggal">Tanggal Dinas
                                            </th>
                                            @foreach ($simpleKomponen as $key => $label)
                                                <th class="px-2 py-3 text-center font-semibold {{ $colMin }} {{ in_array($key, $selectedKomponen) ? '' : 'hidden' }}"
                                                    data-col="{{ $key }}">
                                                    {{ $label }}
                                                    @if ($key === 'peng_riil')
                                                        <div class="text-[11px] font-normal text-slate-400">SBM / Manual</div>
                                                    @endif
                                                </th>
                                            @endforeach
                                            <th class="px-2 py-3 text-center font-semibold {{ $colMinLumpsum }} {{ in_array('lumpsum', $selectedKomponen) ? '' : 'hidden' }}"
                                                data-col="lumpsum">Uang Harian (Lumpsum)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        {{-- Baris "Isi semua": isi sekali lalu terapkan ke semua peserta.
                                        Input di baris ini TIDAK punya name, jadi tidak ikut terkirim ke server. --}}
                                        @if ($tampilIsiMassal && $group['key'] === $isiMassalGrup)
                                            <tr class="isi-massal-row [&>td]:bg-blue-50 [&>td]:border-b [&>td]:border-blue-100 [&>td]:align-top"
                                                data-group="{{ $group['key'] }}">
                                                <td class="px-3 py-3 bg-blue-50 {{ $firstColSticky }}">
                                                    <span class="block text-sm font-semibold text-blue-900">Isi semua</span>
                                                    <span class="block mt-0.5 text-[11px] leading-snug text-blue-800/70">Berlaku untuk semua peserta (PNS &amp; Non PNS). Isi kolom lalu klik "Terapkan".</span>
                                                    <button type="button" class="{{ $isiBtn }} {{ $isiBtnWarna }}"
                                                        data-warna="{{ $isiBtnWarna }}" data-isi="salin-semua"
                                                        title="Samakan semua kolom peserta lain dengan baris pertama">
                                                        Samakan dgn baris 1
                                                    </button>
                                                </td>

                                                <td class="px-2 py-2 {{ $colMinTanggal }}" data-col="tanggal">
                                                    <div class="space-y-0">
                                                        <div class="grid grid-cols-[1fr_auto_1fr] items-end gap-1.5">
                                                            <label class="block min-w-0">
                                                                <span
                                                                    class="block text-[11px] text-slate-500 mb-0.5">Mulai</span>
                                                                <input type="date" class="isi-mulai {{ $dateInput }}"
                                                                    aria-label="Tanggal mulai untuk semua peserta"
                                                                    min="{{ $agendaMulai }}" max="{{ $agendaSelesai }}"
                                                                    value="{{ $agendaMulai }}">
                                                            </label>
                                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                                class="h-3.5 w-3.5 mb-2 text-slate-300 flex-shrink-0" fill="none"
                                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M5 12h14M13 6l6 6-6 6" />
                                                            </svg>
                                                            <label class="block min-w-0">
                                                                <span
                                                                    class="block text-[11px] text-slate-500 mb-0.5">Selesai</span>
                                                                <input type="date" class="isi-selesai {{ $dateInput }}"
                                                                    aria-label="Tanggal selesai untuk semua peserta"
                                                                    min="{{ $agendaMulai }}" max="{{ $agendaSelesai }}"
                                                                    value="{{ $agendaSelesai }}">
                                                            </label>
                                                        </div>
                                                        <button type="button" class="{{ $isiBtn }} {{ $isiBtnWarna }}"
                                                            data-warna="{{ $isiBtnWarna }}" data-isi="tanggal">Terapkan ke
                                                            semua</button>
                                                    </div>
                                                </td>

                                                @foreach ($simpleKomponen as $key => $label)
                                                    <td class="px-2 py-2 {{ $colMin }} {{ in_array($key, $selectedKomponen) ? '' : 'hidden' }}"
                                                        data-col="{{ $key }}">
                                                        @if ($key === 'peng_riil')
                                                            <button type="button" class="{{ $isiBtn }} {{ $isiBtnWarna }}"
                                                                data-warna="{{ $isiBtnWarna }}" data-isi="peng_riil"
                                                                title="Isi Peng. Riil di baris pertama, lalu klik ini untuk menyalinnya ke semua peserta">
                                                                Salin baris 1 ke semua
                                                            </button>
                                                        @else
                                                            <input type="text" inputmode="numeric" placeholder="0"
                                                                class="isi-rupiah {{ $isiInput }}" data-key="{{ $key }}"
                                                                aria-label="{{ $label }} untuk semua peserta">
                                                            <button type="button" class="{{ $isiBtn }} {{ $isiBtnWarna }}"
                                                                data-warna="{{ $isiBtnWarna }}" data-isi="simple"
                                                                data-key="{{ $key }}">Terapkan</button>
                                                        @endif
                                                    </td>
                                                @endforeach

                                                <td class="px-2 py-2 {{ $colMinLumpsum }} {{ in_array('lumpsum', $selectedKomponen) ? '' : 'hidden' }}"
                                                    data-col="lumpsum">
                                                    <div class="space-y-1">
                                                        @foreach ($uhFieldMap as $uhKey => $f)
                                                            <div class="{{ in_array($uhKey, $selectedUh) ? '' : 'hidden' }}"
                                                                data-uh="{{ $uhKey }}">
                                                                <div class="flex items-center gap-1.5">
                                                                    <input type="text" inputmode="numeric" placeholder="hr"
                                                                        class="isi-hari w-11 flex-shrink-0 border border-blue-200 rounded-lg px-0.5 py-1.5 text-center text-xs bg-white focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25"
                                                                        data-hari="{{ $f['hari'] }}"
                                                                        aria-label="Hari {{ $f['label'] }} untuk semua peserta">
                                                                    <span class="text-xs text-blue-800/80">hari {{ $f['label'] }}</span>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                        <button type="button" class="{{ $isiBtn }} {{ $isiBtnWarna }}"
                                                            data-warna="{{ $isiBtnWarna }}" data-isi="hari">Terapkan hari</button>
                                                        <button type="button" class="{{ $isiBtn }} !mt-0.5 font-medium {{ $isiBtnGhostWarna }}"
                                                            data-warna="{{ $isiBtnGhostWarna }}" data-isi="hari-auto">↺
                                                            Otomatis semua</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endif

                                        @forelse ($group['list'] as $p)
                                            @php
                                                $pivot = $p->pivot;
                                                $nama = $p->nama_gelar ?? $p->nama;
                                                $lumpsumAwal = 0;
                                                $ikutLeg = [];
                                                if ($multiTujuan) {
                                                    // Multi-tujuan: hari x rate ada di pivot tiap tujuan. Default ikut semua tujuan.
                                                    $oldIkut = old('ikut_tujuan.' . $p->id);
                                                    foreach ($legsAgenda as $leg) {
                                                        $ikutLeg[$leg->id] = $oldIkut !== null
                                                            ? in_array($leg->id, array_map('intval', (array) $oldIkut), true)
                                                            : $leg->pegawai->contains('id', $p->id);
                                                        if ($ikutLeg[$leg->id]) {
                                                            $lumpsumAwal += (int) ($leg->pegawai->firstWhere('id', $p->id)?->pivot->lumpsum ?? 0);
                                                        }
                                                    }
                                                } else {
                                                    foreach ($uhFieldMap as $f) {
                                                        $lumpsumAwal += ($pivot->{$f['hari']} ?? 0) * ($pivot->{$f['rate']} ?? 0);
                                                    }
                                                }

                                                // Tanggal efektif peserta: kolom pivot kalau diisi, kalau tidak ikut agenda
                                                $tglMulaiPeserta = old(
                                                    'tanggal_mulai.' . $p->id,
                                                    ($pivot->tanggal_mulai ?? null)
                                                    ? \Carbon\Carbon::parse($pivot->tanggal_mulai)->format('Y-m-d')
                                                    : $agendaMulai
                                                );
                                                $tglSelesaiPeserta = old(
                                                    'tanggal_selesai.' . $p->id,
                                                    ($pivot->tanggal_selesai ?? null)
                                                    ? \Carbon\Carbon::parse($pivot->tanggal_selesai)->format('Y-m-d')
                                                    : $agendaSelesai
                                                );
                                            @endphp
                                            <tr class="peserta-row hover:bg-slate-50/70 transition-colors" data-group="{{ $group['key'] }}"
                                                data-multi="{{ $multiTujuan ? '1' : '' }}">
                                                <td class="px-3 py-3 overflow-hidden bg-white lg:bg-transparent {{ $firstColSticky }}">
                                                    {{-- Nama boleh turun baris di HP; di desktop dipotong "..." --}}
                                                    <span class="block font-medium text-slate-800 text-xs leading-snug whitespace-normal break-words lg:text-sm lg:leading-normal lg:truncate"
                                                        title="{{ $nama }}">{{ $nama }}</span>
                                                </td>

                                                {{-- Tanggal dinas per peserta --}}
                                                @if ($multiTujuan)
                                                    {{-- Satu ST ke beberapa daerah: pilih tujuan yang diikuti peserta ini --}}
                                                    <td class="px-2 py-2 {{ $colMinTanggal }}" data-col="tanggal">
                                                        <div class="rounded-xl bg-slate-50 p-2.5 space-y-2 ring-1 ring-inset ring-slate-200">
                                                            <div class="text-[11px] font-medium text-slate-500">Ikut tujuan</div>
                                                            @foreach ($legsAgenda as $leg)
                                                                <label class="flex items-start gap-1.5 text-xs text-slate-700 cursor-pointer">
                                                                    <input type="checkbox" name="ikut_tujuan[{{ $p->id }}][]"
                                                                        value="{{ $leg->id }}" data-leg="{{ $leg->id }}"
                                                                        class="leg-ikut mt-0.5 rounded border-slate-300"
                                                                        @checked($ikutLeg[$leg->id] ?? false)>
                                                                    <span class="leading-tight">
                                                                        <span class="font-medium">{{ $leg->namaSingkat() }}</span><br>
                                                                        <span class="text-slate-400">{{ \App\Models\Agenda::rentang($leg->tanggal_mulai, $leg->tanggal_selesai) }}</span>
                                                                    </span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                @else
                                                    <td class="px-2 py-2 {{ $colMinTanggal }}" data-col="tanggal">
                                                        <div class="space-y-2">
                                                            <div class="grid grid-cols-[1fr_auto_1fr] items-end gap-1.5">
                                                                <label class="block min-w-0">
                                                                    <span
                                                                        class="block text-[11px] text-slate-500 mb-0.5">Mulai</span>
                                                                    <input type="date" name="tanggal_mulai[{{ $p->id }}]"
                                                                        class="tgl-mulai {{ $dateInput }}" aria-label="Tanggal mulai dinas {{ $nama }}"
                                                                        min="{{ $agendaMulai }}" max="{{ $agendaSelesai }}"
                                                                        value="{{ $tglMulaiPeserta }}">
                                                                </label>
                                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                                    class="h-3.5 w-3.5 mb-2 text-slate-300 flex-shrink-0" fill="none"
                                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        d="M5 12h14M13 6l6 6-6 6" />
                                                                </svg>
                                                                <label class="block min-w-0">
                                                                    <span
                                                                        class="block text-[11px] text-slate-500 mb-0.5">Selesai</span>
                                                                    <input type="date" name="tanggal_selesai[{{ $p->id }}]"
                                                                        class="tgl-selesai {{ $dateInput }}"
                                                                        aria-label="Tanggal selesai dinas {{ $nama }}"
                                                                        min="{{ $tglMulaiPeserta }}" max="{{ $agendaSelesai }}"
                                                                        value="{{ $tglSelesaiPeserta }}">
                                                                </label>
                                                            </div>

                                                            <div class="flex items-center justify-between gap-2">
                                                                <span
                                                                    class="inline-flex items-center gap-1 rounded-full {{ $ac['pill'] }} px-2 py-0.5 text-xs font-medium">
                                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                                            d="M8 7V3m8 4V3M5 11h14M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z" />
                                                                    </svg>
                                                                    <span class="row-lama">-</span> hari
                                                                </span>
                                                                <button type="button"
                                                                    class="tgl-reset hidden text-xs text-slate-400 {{ $ac['hoverLink'] }} underline underline-offset-2">Semua
                                                                    hari</button>
                                                            </div>

                                                            <div
                                                                class="row-warn hidden rounded-md bg-amber-50 border border-amber-200 px-2 py-1 text-xs text-amber-700 text-center">
                                                                Total hari UH ≠ lama dinas
                                                            </div>
                                                        </div>
                                                    </td>
                                                @endif

                                                @foreach ($simpleKomponen as $key => $label)
                                                    @if ($key === 'peng_riil')
                                                        @php
                                                            // ==== Peng. Riil mendukung multi-entry ====
                                                            // Disimpan sebagai JSON array di kolom pivot `peng_riil_detail`,
                                                            // tiap entry: {mode, value, rate_id, tujuan, keterangan}.
                                                            $pengRiilDetailRaw = $pivot->peng_riil_detail ?? null;
                                                            $pengRiilEntries = [];
                                                            if ($pengRiilDetailRaw) {
                                                                $decoded = is_string($pengRiilDetailRaw)
                                                                    ? json_decode($pengRiilDetailRaw, true)
                                                                    : $pengRiilDetailRaw;
                                                                if (is_array($decoded)) {
                                                                    $pengRiilEntries = $decoded;
                                                                }
                                                            }
                                                            // Fallback: migrasikan data lama (single mode/value) jadi 1 entry
                                                            if (empty($pengRiilEntries) && ($pivot->peng_riil ?? 0) > 0) {
                                                                $oldMode = $pivot->peng_riil_mode ?? 'manual';
                                                                $oldRateId = $pivot->peng_riil_rate_id ?? '';
                                                                $pengRiilEntries = [
                                                                    [
                                                                        'mode' => $oldMode,
                                                                        'value' => (int) ($pivot->peng_riil ?? 0),
                                                                        'rate_id' => $oldRateId,
                                                                        'tujuan' => $pengRiilRateNameById[$oldRateId] ?? '',
                                                                        'keterangan' => '',
                                                                    ]
                                                                ];
                                                            }
                                                            $pengRiilTotal = collect($pengRiilEntries)->sum(fn($e) => (int) ($e['value'] ?? 0));
                                                            $pengRiilCount = count($pengRiilEntries);
                                                        @endphp
                                                        <td class="px-2 py-2 {{ $colMin }} {{ in_array('peng_riil', $selectedKomponen) ? '' : 'hidden' }}"
                                                            data-col="peng_riil">
                                                            <button type="button"
                                                                class="peng-riil-open-btn w-full border border-slate-200 bg-white rounded-lg px-2 py-2 text-xs text-slate-600 shadow-sm hover:bg-slate-50 {{ $ac['hoverBtn'] }} transition text-center"
                                                                data-pegawai-id="{{ $p->id }}" data-nama="{{ $nama }}"
                                                                data-detail='{{ json_encode($pengRiilEntries, JSON_UNESCAPED_UNICODE) }}'>
                                                                <span class="peng-riil-display font-semibold text-slate-700 block">
                                                                    {{ $pengRiilTotal ? 'Rp ' . number_format($pengRiilTotal) : 'Isi Peng. Riil' }}
                                                                </span>
                                                                <span class="peng-riil-sub block text-[11px] text-slate-400">
                                                                    @if ($pengRiilCount > 1)
                                                                        {{ $pengRiilCount }} item
                                                                    @elseif ($pengRiilCount === 1)
                                                                        {{ $pengRiilEntries[0]['mode'] === 'sbm' ? 'SBM' : 'Manual' }}
                                                                    @endif
                                                                </span>
                                                            </button>

                                                            <input type="hidden" class="col-peng_riil" name="peng_riil[{{ $p->id }}]"
                                                                data-group="{{ $group['key'] }}" value="{{ $pengRiilTotal }}">
                                                            <input type="hidden" class="peng-riil-detail-field"
                                                                name="peng_riil_detail[{{ $p->id }}]"
                                                                value='{{ json_encode($pengRiilEntries, JSON_UNESCAPED_UNICODE) }}'>
                                                        </td>
                                                    @else
                                                        <td class="px-2 py-2 {{ $colMin }} {{ in_array($key, $selectedKomponen) ? '' : 'hidden' }}"
                                                            data-col="{{ $key }}">
                                                            <input type="text" inputmode="numeric" name="{{ $key }}[{{ $p->id }}]"
                                                                placeholder="0"
                                                                class="rupiah-input col-{{ $key }} w-full {{ $inputBase }} px-2 py-2 text-sm tabular-nums {{ $ac['focus'] }}"
                                                                data-group="{{ $group['key'] }}"
                                                                value="{{ $cleanNum($pivot->{$key} ?? null) }}">
                                                        </td>
                                                    @endif
                                                @endforeach

                                                @if ($multiTujuan)
                                                    <td class="px-2 py-2 {{ $colMinLumpsum }} {{ in_array('lumpsum', $selectedKomponen) ? '' : 'hidden' }}"
                                                        data-col="lumpsum">
                                                        <div class="space-y-2">
                                                            @foreach ($legsAgenda as $leg)
                                                                @php
                                                                    $legPivot = $leg->pegawai->firstWhere('id', $p->id)?->pivot;
                                                                    $legRatesView = $ratesPerLeg[$leg->id] ?? [];
                                                                    // Belum pernah diisi: jenis UH aktif pertama langsung diisi sebesar lama tujuan ini
                                                                    $legAdaHari = collect($uhFieldMap)->contains(
                                                                        fn($f) => (int) ($legPivot->{$f['hari']} ?? 0) > 0
                                                                    );
                                                                    $uhPertama = collect($selectedUh)->first(fn($k) => isset($uhFieldMap[$k]));
                                                                @endphp
                                                                <div class="leg-uh rounded-xl border border-slate-200 bg-slate-50/70 p-2 space-y-1.5 {{ ($ikutLeg[$leg->id] ?? false) ? '' : 'hidden' }}"
                                                                    data-leg-block="{{ $leg->id }}">
                                                                    <div class="text-xs font-semibold text-slate-700">
                                                                        {{ $leg->namaSingkat() }} · {{ $leg->lamaHari() }} hari
                                                                    </div>
                                                                    @foreach ($uhFieldMap as $uhKey => $f)
                                                                        @php
                                                                            $hariDefault = $legAdaHari
                                                                                ? ($legPivot->{$f['hari']} ?? '')
                                                                                : ($uhKey === $uhPertama ? $leg->lamaHari() : '');
                                                                            $hariNilai = old("uh_leg.{$p->id}.{$leg->id}.{$f['hari']}", $hariDefault);
                                                                        @endphp
                                                                        <div class="{{ in_array($uhKey, $selectedUh) ? '' : 'hidden' }}"
                                                                            data-uh="{{ $uhKey }}">
                                                                            <div class="text-[11px] font-medium text-slate-500 leading-tight">{{ $f['label'] }}</div>
                                                                            <div class="flex items-center gap-1">
                                                                                <input type="text" inputmode="numeric"
                                                                                    name="uh_leg[{{ $p->id }}][{{ $leg->id }}][{{ $f['hari'] }}]"
                                                                                    placeholder="hr"
                                                                                    class="hari-input w-11 flex-shrink-0 {{ $inputBase }} px-1 py-1.5 text-xs {{ $ac['focus'] }}"
                                                                                    data-group="{{ $group['key'] }}"
                                                                                    value="{{ $hariNilai }}">
                                                                                <span class="text-xs text-slate-300 flex-shrink-0">×</span>
                                                                                <input type="text" inputmode="numeric" readonly
                                                                                    class="rupiah-input w-full border border-slate-200 bg-slate-50 rounded-lg px-1.5 py-1.5 text-center text-xs text-slate-500 cursor-not-allowed outline-none tabular-nums"
                                                                                    data-group="{{ $group['key'] }}"
                                                                                    title="Dipatok dari SBM sesuai tujuan {{ $leg->namaSingkat() }}"
                                                                                    value="{{ $legRatesView[$uhKey] ?? 0 }}">
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endforeach
                                                            <div class="text-xs text-slate-500 text-right pt-1.5 border-t border-slate-100">
                                                                Total: <span class="row-lumpsum-total font-semibold text-slate-900 tabular-nums">Rp
                                                                    {{ number_format($lumpsumAwal) }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                @else
                                                    <td class="px-2 py-2 {{ $colMinLumpsum }} {{ in_array('lumpsum', $selectedKomponen) ? '' : 'hidden' }}"
                                                        data-col="lumpsum">
                                                        <div class="space-y-1">
                                                            <div class="flex items-center justify-between gap-1 text-[11px]">
                                                                <span class="uh-mode-label text-slate-400">Otomatis dari tanggal</span>
                                                                <button type="button"
                                                                    class="uh-auto-btn hidden {{ $ac['link'] }} font-medium hover:underline">↺
                                                                    Otomatis</button>
                                                            </div>
                                                            @foreach ($uhFieldMap as $uhKey => $f)
                                                                <div class="{{ in_array($uhKey, $selectedUh) ? '' : 'hidden' }}"
                                                                    data-uh="{{ $uhKey }}">
                                                                    <div class="text-[11px] font-medium text-slate-500 leading-tight">{{ $f['label'] }}
                                                                    </div>
                                                                    <div class="flex items-center gap-1">
                                                                        <input type="text" inputmode="numeric"
                                                                            name="{{ $f['hari'] }}[{{ $p->id }}]" placeholder="hr"
                                                                            class="hari-input col-{{ $f['hari'] }} w-11 flex-shrink-0 {{ $inputBase }} px-1 py-1.5 text-xs {{ $ac['focus'] }}"
                                                                            data-group="{{ $group['key'] }}"
                                                                            value="{{ $pivot->{$f['hari']} ?? '' }}">
                                                                        <span class="text-xs text-slate-300 flex-shrink-0">×</span>
                                                                        <input type="text" inputmode="numeric" readonly
                                                                            name="{{ $f['rate'] }}[{{ $p->id }}]" placeholder="0"
                                                                            class="rupiah-input col-{{ $f['rate'] }} w-full border border-slate-200 bg-slate-50 rounded-lg px-1.5 py-1.5 text-center text-xs text-slate-500 cursor-not-allowed outline-none tabular-nums"
                                                                            data-group="{{ $group['key'] }}"
                                                                            title="Dipatok dari SBM sesuai tujuan agenda"
                                                                            value="{{ $uhRates[$uhKey] }}">
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                            <div
                                                                class="text-xs text-slate-500 text-right pt-1.5 border-t border-slate-100">
                                                                Total: <span class="row-lumpsum-total font-semibold text-slate-900 tabular-nums">Rp
                                                                    {{ number_format($lumpsumAwal) }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="100%" class="cell-empty px-4 py-6 text-center text-slate-400">
                                                    Belum ada peserta di kategori ini. Tambahkan dulu lewat halaman "Buat Agenda", ya.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    @if ($group['list']->isNotEmpty())
                                        <tfoot>
                                            <tr class="bg-slate-50 border-t-2 border-slate-200 font-semibold text-slate-900 text-sm tabular-nums">
                                                <td class="px-3 py-3 bg-slate-50 lg:bg-transparent {{ $firstColSticky }}">Subtotal</td>
                                                <td class="{{ $colMinTanggal }}" data-col="tanggal"></td>
                                                @foreach ($simpleKomponen as $key => $label)
                                                    <td class="px-2 py-3 text-center {{ $colMin }} total-{{ $key }} {{ in_array($key, $selectedKomponen) ? '' : 'hidden' }}"
                                                        data-group="{{ $group['key'] }}" data-col="{{ $key }}">Rp 0</td>
                                                @endforeach
                                                <td class="px-2 py-3 text-center {{ $colMinLumpsum }} total-lumpsum {{ in_array('lumpsum', $selectedKomponen) ? '' : 'hidden' }}"
                                                    data-group="{{ $group['key'] }}" data-col="lumpsum">Rp 0</td>
                                            </tr>
                                        </tfoot>
                                    @endif
                                </table>
                            </div>
                            @if ($group['list']->count() > 1)
                                <div class="px-4 sm:px-5 py-2.5 border-t border-slate-100 bg-slate-50/60 text-xs text-slate-500">
                                    Tips: salin satu kolom dari Excel, tempel di baris pertama, dan isinya langsung turun ke baris-baris di bawahnya. Praktis!
                                </div>
                            @endif
                        </div>
                @endforeach

                <div class="sticky bottom-4 z-10">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-slate-200 bg-white/90 backdrop-blur px-4 py-3 shadow-lg shadow-slate-900/5">
                        <div class="flex items-center gap-3">
                            <span class="hidden h-7 w-7 shrink-0 place-items-center rounded-full bg-blue-700 text-xs font-semibold text-white sm:grid">3</span>
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Total biaya agenda</p>
                                <p class="flex flex-wrap items-baseline gap-x-2 text-lg font-bold tabular-nums text-slate-900"><span id="grand-total">Rp 0</span>
                                    <span class="text-xs font-medium text-slate-500">PNS <span id="grand-pns" class="text-slate-700">Rp 0</span> · Non PNS <span id="grand-nonpns" class="text-slate-700">Rp 0</span></span></p>
                            </div>
                        </div>
                        <button type="submit"
                            class="inline-flex h-10 w-full items-center justify-center rounded-md bg-blue-700 px-5 text-sm font-medium text-white transition-colors hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-2 sm:w-auto">
                            {{ empty($agenda->mak) ? 'Simpan & Lanjut ke Anggaran' : 'Simpan Peserta' }}
                        </button>
                    </div>
                </div>

                {{-- Popup Peng. Riil — satu modal dipakai bareng buat semua baris peserta.
                Mendukung banyak entry sekaligus (tombol "+ Tambah"), tiap entry bisa
                Manual atau Sesuai SBM sendiri-sendiri. --}}
                <div id="peng-riil-modal"
                    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
                    <div class="bg-white rounded-2xl shadow-2xl ring-1 ring-slate-900/5 w-full max-w-md p-5 space-y-4 max-h-[90vh] overflow-y-auto"
                        onclick="event.stopPropagation()">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="font-semibold text-slate-800">Isi Peng. Riil</h3>
                            <button type="button" id="peng-riil-modal-close"
                                class="text-slate-400 hover:text-slate-600 text-xl leading-none px-2 -mr-2">&times;</button>
                        </div>
                        <p class="text-xs text-slate-500" id="peng-riil-modal-nama"></p>

                        <div id="peng-riil-modal-entries" class="space-y-3"></div>

                        <button type="button" id="peng-riil-modal-add"
                            class="w-full text-xs font-medium text-blue-600 hover:text-blue-700 border border-dashed border-blue-300 hover:border-blue-400 rounded-lg py-2.5 sm:py-2 transition">
                            <span class="inline-flex items-center justify-center gap-1.5"><svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg><span>Tambah</span></span>
                        </button>

                        <div class="text-xs text-slate-600 text-right pt-1 border-t border-slate-100">
                            Total: <span id="peng-riil-modal-total" class="font-semibold text-slate-800">Rp 0</span>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" id="peng-riil-modal-cancel"
                                class="h-9 rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50">Batal</button>
                            <button type="button" id="peng-riil-modal-save"
                                class="h-9 rounded-md bg-blue-700 px-4 text-sm font-medium text-white transition-colors hover:bg-blue-800">Simpan</button>
                        </div>
                    </div>

                    {{-- Template satu baris entry Peng. Riil, di-clone tiap klik "+ Tambah" --}}
                    <template id="peng-riil-entry-template">
                        <div class="peng-riil-entry border border-slate-200 bg-slate-50/60 rounded-xl p-3 space-y-2.5 relative">
                            <button type="button"
                                class="peng-riil-entry-remove absolute top-1.5 right-1.5 text-slate-300 hover:text-red-500 text-lg sm:text-sm leading-none w-7 h-7 sm:w-5 sm:h-5 flex items-center justify-center">&times;</button>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs pr-7">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" class="entry-mode-radio" value="manual" checked>
                                    Manual (At Cost)
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" class="entry-mode-radio" value="sbm">
                                    Sesuai SBM
                                </label>
                            </div>

                            <div class="entry-manual-section">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Nominal</label>
                                <input type="text" inputmode="numeric" placeholder="0"
                                    class="entry-manual-input w-full border border-slate-200 rounded-lg bg-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25 outline-none transition">
                            </div>

                            <div class="entry-sbm-section hidden">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Tujuan</label>
                                <select
                                    class="entry-sbm-select w-full border border-slate-200 rounded-lg bg-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25 outline-none transition">
                                    <option value="">Pilih tujuan</option>
                                    @foreach ($pengRiilRates as $kategori => $rates)
                                        <optgroup
                                            label="{{ $kategori === 'jabodetabek' ? 'Transport Jakarta' : 'Transport Daerah' }}">
                                            @foreach ($rates as $r)
                                                <option value="{{ $r->id }}" data-rate="{{ (int) $r->rate_one_way }}"
                                                    data-kategori="{{ $kategori }}" data-tujuan="{{ $r->tujuan }}">
                                                    {{ $r->tujuan }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-slate-500 mt-1.5">
                                    Rate PP (2x satu arah): <span
                                        class="entry-sbm-preview font-semibold text-slate-700">Rp 0</span>
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan</label>
                                <input type="text" placeholder="mis. Transport Jakarta – Kab. Bogor PP"
                                    class="entry-keterangan-input w-full border border-slate-200 rounded-lg px-3 py-2 text-xs focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none transition">
                            </div>
                        </div>
                    </template>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Daftar SEMUA kolom "simple" & pasangan hari/rate lumpsum yang mungkin ada.
        // Totalnya tetap dihitung walau kolomnya disembunyikan.
        const SIMPLE_COLS = @json(array_keys($simpleKomponen));
        const LUMPSUM_FIELDS = @json(array_values(array_map(
            fn($f) => ['hari' => $f['hari'], 'rate' => $f['rate']],
            $uhFieldMap
        )));
        const LUMPSUM_RATE_COLS = new Set(LUMPSUM_FIELDS.map(f => 'col-' + f.rate));

        // ==== Toggle kolom tabel real-time sesuai chip "Komponen Biaya" & "Jenis Uang Harian" ====
        document.querySelectorAll('input[name="komponen_biaya[]"]').forEach(function (cb) {
            function syncKomponenCol() {
                document.querySelectorAll('[data-col="' + cb.value + '"]').forEach(function (el) {
                    el.classList.toggle('hidden', !cb.checked);
                });
            }
            cb.addEventListener('change', syncKomponenCol);
            syncKomponenCol();
        });

        document.querySelectorAll('input[name="jenis_uang_harian[]"]').forEach(function (cb) {
            function syncUhPair() {
                document.querySelectorAll('[data-uh="' + cb.value + '"]').forEach(function (el) {
                    el.classList.toggle('hidden', !cb.checked);
                });
            }
            cb.addEventListener('change', syncUhPair);
            syncUhPair();
        });

        // Ambil digit murni saja dari sebuah string
        function onlyDigits(value) {
            return String(value ?? '').replace(/\D/g, '');
        }

        // Format angka jadi "500.000"
        function formatRupiah(rawValue) {
            const digits = onlyDigits(rawValue);
            if (!digits) return '';
            const trimmed = digits.replace(/^0+(?=\d)/, '');
            return trimmed.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // Hitung total lumpsum satu baris dari semua pasangan hari/rate yang aktif
        // Tiap blok [data-uh] berisi satu pasang hari x rate. Agenda satu tujuan: satu blok per jenis UH.
        // Multi-tujuan: satu blok per jenis UH per tujuan (di dalam [data-leg-block]).
        function rowLumpsumValue(row) {
            let total = 0;
            row.querySelectorAll('[data-uh]').forEach(function (blk) {
                if (blk.classList.contains('hidden')) return; // jenis UH tidak aktif
                const legBlk = blk.closest('[data-leg-block]');
                if (legBlk && legBlk.classList.contains('hidden')) return; // tujuan tidak diikuti
                const hariEl = blk.querySelector('.hari-input');
                const rateEl = blk.querySelector('.rupiah-input');
                if (!hariEl || !rateEl) return;
                const hari = parseInt(onlyDigits(hariEl.value) || '0', 10);
                const rate = parseInt(onlyDigits(rateEl.value) || '0', 10);
                total += hari * rate;
            });
            return total;
        }

        function updateRowLumpsumDisplay(row) {
            const display = row.querySelector('.row-lumpsum-total');
            if (display) {
                display.textContent = 'Rp ' + (formatRupiah(String(rowLumpsumValue(row))) || '0');
            }
        }

        function recalcTotals(group) {
            SIMPLE_COLS.forEach(function (col) {
                let sum = 0;
                document.querySelectorAll('input.col-' + col + '[data-group="' + group + '"]').forEach(function (input) {
                    sum += parseInt(onlyDigits(input.value) || '0', 10);
                });
                const target = document.querySelector('.total-' + col + '[data-group="' + group + '"]');
                if (target) {
                    target.textContent = sum ? ('Rp ' + formatRupiah(String(sum))) : 'Rp 0';
                }
            });

            let lumpsumSum = 0;
            document.querySelectorAll('tr.peserta-row[data-group="' + group + '"]').forEach(function (row) {
                lumpsumSum += rowLumpsumValue(row);
            });
            const lumpsumTarget = document.querySelector('.total-lumpsum[data-group="' + group + '"]');
            if (lumpsumTarget) {
                lumpsumTarget.textContent = lumpsumSum ? ('Rp ' + formatRupiah(String(lumpsumSum))) : 'Rp 0';
            }
        }

        // ==== Tanggal dinas per peserta -> lama hari -> hari uang harian ====
        // Hari UH terisi otomatis dari tanggal. Begitu user mengetik hari secara manual,
        // baris itu masuk mode "manual" (tidak ditimpa lagi) sampai user klik "↺ Otomatis".
        const AGENDA_MULAI = @json($agendaMulai);
        const AGENDA_SELESAI = @json($agendaSelesai);

        function lamaHari(row) {
            const m = row.querySelector('.tgl-mulai')?.value;
            const s = row.querySelector('.tgl-selesai')?.value;
            if (!m || !s) return 0;
            const d = Math.round((new Date(s) - new Date(m)) / 86400000) + 1;
            return d > 0 ? d : 0;
        }

        function activeUhBlocks(row) {
            return Array.from(row.querySelectorAll('[data-uh]'))
                .filter(el => !el.classList.contains('hidden'));
        }

        function activeUhValues(row) {
            return activeUhBlocks(row).map(function (el) {
                return parseInt(onlyDigits(el.querySelector('.hari-input').value) || '0', 10);
            });
        }

        function updateWarn(row) {
            const lama = lamaHari(row);
            const total = activeUhValues(row).reduce((a, b) => a + b, 0);
            const warn = row.querySelector('.row-warn');
            if (warn) warn.classList.toggle('hidden', !(total > 0 && lama > 0 && total !== lama));
        }

        function setMode(row, manual) {
            row.dataset.manual = manual ? '1' : '';
            const label = row.querySelector('.uh-mode-label');
            const btn = row.querySelector('.uh-auto-btn');
            if (label) label.textContent = manual ? 'Diisi manual' : 'Otomatis dari tanggal';
            if (btn) btn.classList.toggle('hidden', !manual);
        }

        // Jenis UH aktif pertama diisi penuh sesuai lama dinas, yang lain dikosongkan
        function applyAutoDays(row) {
            const lama = lamaHari(row);
            const active = activeUhBlocks(row);
            row.querySelectorAll('[data-uh]').forEach(function (block) {
                const input = block.querySelector('.hari-input');
                input.value = (active.indexOf(block) === 0 && lama) ? String(lama) : '';
            });
        }

        // Data yang sudah tersimpan: kalau cocok dengan hasil otomatis -> mode otomatis,
        // kalau beda (diatur manual sebelumnya) -> mode manual supaya tidak tertimpa.
        function detectInitialMode(row) {
            const lama = lamaHari(row);
            const vals = activeUhValues(row);
            const total = vals.reduce((a, b) => a + b, 0);
            const auto = total === 0 || (vals[0] === lama && vals.slice(1).every(v => v === 0));
            setMode(row, !auto);
        }

        function syncRowDays(row) {
            // Multi-tujuan: hari UH diisi per tujuan (bukan dari tanggal peserta), jadi cukup hitung ulang total.
            if (row.dataset.multi === '1') {
                updateRowLumpsumDisplay(row);
                recalcTotals(row.dataset.group);
                return;
            }

            const lama = lamaHari(row);
            const lamaEl = row.querySelector('.row-lama');
            if (lamaEl) lamaEl.textContent = lama || '-';

            const mulai = row.querySelector('.tgl-mulai');
            const selesai = row.querySelector('.tgl-selesai');
            const resetBtn = row.querySelector('.tgl-reset');
            if (resetBtn && mulai && selesai) {
                const beda = mulai.value !== AGENDA_MULAI || selesai.value !== AGENDA_SELESAI;
                resetBtn.classList.toggle('hidden', !beda);
            }

            if (row.dataset.manual !== '1') applyAutoDays(row);

            updateWarn(row);
            updateRowLumpsumDisplay(row);
            recalcTotals(row.dataset.group);
        }

        document.querySelectorAll('tr.peserta-row').forEach(function (row) {
            const mulai = row.querySelector('.tgl-mulai');
            const selesai = row.querySelector('.tgl-selesai');
            if (!mulai || !selesai) return;

            function onDateChange(source) {
                if (mulai.value && selesai.value && mulai.value > selesai.value) {
                    if (source === 'selesai') mulai.value = selesai.value;
                    else selesai.value = mulai.value;
                }
                if (mulai.value) selesai.min = mulai.value;
                syncRowDays(row);
            }

            ['change', 'input'].forEach(function (ev) {
                mulai.addEventListener(ev, function () { onDateChange('mulai'); });
                selesai.addEventListener(ev, function () { onDateChange('selesai'); });
            });

            // "Semua hari" -> kembali ke rentang penuh surat tugas
            const resetBtn = row.querySelector('.tgl-reset');
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    mulai.value = AGENDA_MULAI;
                    selesai.value = AGENDA_SELESAI;
                    selesai.min = AGENDA_MULAI;
                    syncRowDays(row);
                });
            }

            // "↺ Otomatis" -> buang isian manual, hari UH ikut tanggal lagi
            const autoBtn = row.querySelector('.uh-auto-btn');
            if (autoBtn) {
                autoBtn.addEventListener('click', function () {
                    setMode(row, false);
                    syncRowDays(row);
                });
            }
        });

        // Kalau chip "Jenis Uang Harian" diubah, hitung ulang semua baris
        // (listener ini didaftarkan SETELAH listener toggle di atas, jadi class hidden sudah terbarui)
        document.querySelectorAll('input[name="jenis_uang_harian[]"]').forEach(function (cb) {
            cb.addEventListener('change', function () {
                document.querySelectorAll('tr.peserta-row').forEach(function (row) { syncRowDays(row); });
            });
        });

        // ==== Popup Peng. Riil: satu modal dipakai bareng buat semua baris peserta ====
        (function () {
            const modal = document.getElementById('peng-riil-modal');
            if (!modal) return;

            const entriesContainer = document.getElementById('peng-riil-modal-entries');
            const template = document.getElementById('peng-riil-entry-template');
            const addBtn = document.getElementById('peng-riil-modal-add');
            const totalDisplay = document.getElementById('peng-riil-modal-total');
            const namaLabel = document.getElementById('peng-riil-modal-nama');
            let activeBtn = null;
            let entryCounter = 0;

            function entryValue(entryEl) {
                const isSbm = entryEl.querySelector('.entry-mode-radio[value="sbm"]').checked;
                if (isSbm) {
                    const opt = entryEl.querySelector('.entry-sbm-select').selectedOptions[0];
                    return opt && opt.value ? parseInt(opt.dataset.rate || '0', 10) * 2 : 0;
                }
                return parseInt(onlyDigits(entryEl.querySelector('.entry-manual-input').value) || '0', 10);
            }

            function updateModalTotal() {
                let total = 0;
                entriesContainer.querySelectorAll('.peng-riil-entry').forEach(function (el) {
                    total += entryValue(el);
                });
                totalDisplay.textContent = 'Rp ' + (formatRupiah(String(total)) || '0');
            }

            function syncEntryMode(entryEl) {
                const isSbm = entryEl.querySelector('.entry-mode-radio[value="sbm"]').checked;
                entryEl.querySelector('.entry-manual-section').classList.toggle('hidden', isSbm);
                entryEl.querySelector('.entry-sbm-section').classList.toggle('hidden', !isSbm);
            }

            // Keterangan otomatis: "Transport Jakarta – (tujuan) PP" untuk Jabodetabek,
            // atau "Transport Daerah (tujuan) PP" untuk provinsi.
            function updateEntryKeterangan(entryEl) {
                const select = entryEl.querySelector('.entry-sbm-select');
                const preview = entryEl.querySelector('.entry-sbm-preview');
                const keteranganInput = entryEl.querySelector('.entry-keterangan-input');
                const opt = select.selectedOptions[0];

                if (!opt || !opt.value) {
                    preview.textContent = 'Rp 0';
                    return;
                }

                const rate = parseInt(opt.dataset.rate || '0', 10) * 2;
                preview.textContent = 'Rp ' + (formatRupiah(String(rate)) || '0');

                const tujuan = opt.dataset.tujuan || opt.textContent.trim();
                keteranganInput.value = opt.dataset.kategori === 'jabodetabek'
                    ? 'Transport Jakarta – ' + tujuan + ' PP'
                    : 'Transport Daerah (' + tujuan + ') PP';
            }

            function wireEntry(entryEl) {
                entryCounter++;
                // radio per-entry perlu name unik biar tidak "berbagi" pilihan antar entry
                const radioName = 'peng-riil-entry-mode-' + entryCounter;
                entryEl.querySelectorAll('.entry-mode-radio').forEach(function (r) { r.name = radioName; });

                entryEl.querySelectorAll('.entry-mode-radio').forEach(function (r) {
                    r.addEventListener('change', function () {
                        syncEntryMode(entryEl);
                        updateModalTotal();
                    });
                });

                const manualInput = entryEl.querySelector('.entry-manual-input');
                manualInput.addEventListener('input', function () {
                    manualInput.value = onlyDigits(manualInput.value);
                    updateModalTotal();
                });
                manualInput.addEventListener('blur', function () {
                    manualInput.value = formatRupiah(manualInput.value);
                });

                const sbmSelect = entryEl.querySelector('.entry-sbm-select');
                sbmSelect.addEventListener('change', function () {
                    updateEntryKeterangan(entryEl);
                    updateModalTotal();
                });

                entryEl.querySelector('.peng-riil-entry-remove').addEventListener('click', function () {
                    if (entriesContainer.querySelectorAll('.peng-riil-entry').length <= 1) {
                        // selalu sisakan minimal 1 baris — reset jadi kosong
                        entryEl.remove();
                        addEntry();
                        updateModalTotal();
                        return;
                    }
                    entryEl.remove();
                    updateModalTotal();
                });
            }

            function addEntry(data) {
                const frag = template.content.cloneNode(true);
                const entryEl = frag.querySelector('.peng-riil-entry');
                entriesContainer.appendChild(frag);
                wireEntry(entryEl);

                if (data) {
                    const isSbm = data.mode === 'sbm';
                    entryEl.querySelector('.entry-mode-radio[value="' + (isSbm ? 'sbm' : 'manual') + '"]').checked = true;
                    syncEntryMode(entryEl);

                    if (isSbm) {
                        entryEl.querySelector('.entry-sbm-select').value = data.rate_id || '';
                        updateEntryKeterangan(entryEl);
                    } else {
                        entryEl.querySelector('.entry-manual-input').value = formatRupiah(String(data.value || ''));
                    }
                    if (data.keterangan) {
                        entryEl.querySelector('.entry-keterangan-input').value = data.keterangan;
                    }
                }

                return entryEl;
            }

            function openModal(btn) {
                activeBtn = btn;
                namaLabel.textContent = btn.dataset.nama || '';
                entriesContainer.innerHTML = '';

                let detail = [];
                try {
                    detail = JSON.parse(btn.dataset.detail || '[]');
                } catch (e) {
                    detail = [];
                }

                if (Array.isArray(detail) && detail.length) {
                    detail.forEach(function (d) { addEntry(d); });
                } else {
                    addEntry();
                }

                updateModalTotal();
                modal.classList.remove('hidden');
            }

            function closeModal() {
                modal.classList.add('hidden');
                activeBtn = null;
            }

            addBtn.addEventListener('click', function () {
                addEntry();
                updateModalTotal();
            });

            document.querySelectorAll('.peng-riil-open-btn').forEach(function (btn) {
                btn.addEventListener('click', function () { openModal(btn); });
            });

            document.getElementById('peng-riil-modal-close').addEventListener('click', closeModal);
            document.getElementById('peng-riil-modal-cancel').addEventListener('click', closeModal);
            modal.addEventListener('click', closeModal); // klik area gelap di luar kartu

            document.getElementById('peng-riil-modal-save').addEventListener('click', function () {
                if (!activeBtn) return;

                const entries = [];
                entriesContainer.querySelectorAll('.peng-riil-entry').forEach(function (entryEl) {
                    const isSbm = entryEl.querySelector('.entry-mode-radio[value="sbm"]').checked;
                    const keterangan = entryEl.querySelector('.entry-keterangan-input').value.trim();

                    if (isSbm) {
                        const opt = entryEl.querySelector('.entry-sbm-select').selectedOptions[0];
                        if (!opt || !opt.value) return; // skip entry SBM yang belum pilih tujuan
                        entries.push({
                            mode: 'sbm',
                            value: parseInt(opt.dataset.rate || '0', 10) * 2,
                            rate_id: opt.value,
                            tujuan: opt.dataset.tujuan || opt.textContent.trim(),
                            keterangan: keterangan,
                        });
                    } else {
                        const value = parseInt(onlyDigits(entryEl.querySelector('.entry-manual-input').value) || '0', 10);
                        if (!value && !keterangan) return; // skip entry manual kosong total
                        entries.push({
                            mode: 'manual',
                            value: value,
                            rate_id: '',
                            tujuan: '',
                            keterangan: keterangan,
                        });
                    }
                });

                const pegawaiId = activeBtn.dataset.pegawaiId;
                const valueInput = document.querySelector('input.col-peng_riil[name="peng_riil[' + pegawaiId + ']"]');
                const detailField = document.querySelector('.peng-riil-detail-field[name="peng_riil_detail[' + pegawaiId + ']"]');
                const displayEl = activeBtn.querySelector('.peng-riil-display');
                const subEl = activeBtn.querySelector('.peng-riil-sub');

                const total = entries.reduce(function (sum, e) { return sum + (e.value || 0); }, 0);
                const entriesJson = JSON.stringify(entries);

                activeBtn.dataset.detail = entriesJson;
                valueInput.value = total;
                detailField.value = entriesJson;

                displayEl.textContent = total ? 'Rp ' + formatRupiah(String(total)) : 'Isi Peng. Riil';
                subEl.textContent = entries.length > 1
                    ? entries.length + ' item'
                    : (entries.length === 1 ? (entries[0].mode === 'sbm' ? 'SBM' : 'Manual') : '');

                recalcTotals(valueInput.dataset.group);
                closeModal();
            });
        })();

        document.querySelectorAll('.rupiah-input').forEach(function (input) {
            // saat halaman dimuat: tampilkan dengan format titik
            input.value = formatRupiah(input.value);

            // saat field difokus: tampilkan angka polos, biar gampang diedit
            input.addEventListener('focus', function () {
                input.value = onlyDigits(input.value);
                requestAnimationFrame(function () {
                    input.setSelectionRange(input.value.length, input.value.length);
                });
            });

            // saat mengetik: hanya izinkan digit, tanpa reformat live (hindari bug kursor)
            input.addEventListener('input', function () {
                input.value = onlyDigits(input.value);
                const row = input.closest('tr.peserta-row');
                if (row) {
                    const isLumpsumRate = Array.from(input.classList).some(c => LUMPSUM_RATE_COLS.has(c));
                    if (isLumpsumRate) updateRowLumpsumDisplay(row);
                }
                recalcTotals(input.dataset.group);
            });

            // saat pindah field: format ulang jadi "500.000"
            input.addEventListener('blur', function () {
                input.value = formatRupiah(input.value);
            });
        });

        // Input jumlah hari (semua jenis UH aktif): digit saja, maksimal 2 digit, tanpa format ribuan
        document.querySelectorAll('.hari-input').forEach(function (input) {
            input.value = onlyDigits(input.value);

            input.addEventListener('input', function () {
                input.value = onlyDigits(input.value).slice(0, 2);
                const row = input.closest('tr.peserta-row');
                setMode(row, true);
                updateWarn(row);
                updateRowLumpsumDisplay(row);
                recalcTotals(input.dataset.group);
            });
        });

        // Inisialisasi: deteksi mode tiap baris (otomatis / manual), isi hari UH dari tanggal, hitung total
        document.querySelectorAll('tr.peserta-row').forEach(function (row) {
            detectInitialMode(row);
            syncRowDays(row);
        });
        ['pns', 'nonpns'].forEach(recalcTotals);

        // ==== Multi-tujuan: centang tujuan yang diikuti peserta -> munculkan/sembunyikan uang harian tujuan itu ====
        document.querySelectorAll('tr.peserta-row[data-multi="1"]').forEach(function (row) {
            row.querySelectorAll('.leg-ikut').forEach(function (cb) {
                cb.addEventListener('change', function () {
                    const blk = row.querySelector('[data-leg-block="' + cb.dataset.leg + '"]');
                    if (blk) blk.classList.toggle('hidden', !cb.checked);
                    updateRowLumpsumDisplay(row);
                    recalcTotals(row.dataset.group);
                });
            });
        });

        // ==== Isi massal & paste dari Excel ====
        // Semua di sisi browser saja: hanya mengisi input yang sudah ada, lalu
        // menghitung ulang total. Penyimpanan tetap lewat tombol Simpan seperti biasa.
        function barisGrup(group) {
            return Array.from(document.querySelectorAll('tr.peserta-row[data-group="' + group + '"]'));
        }

        function segarkanBaris(row) {
            updateWarn(row);
            updateRowLumpsumDisplay(row);
        }

        // Warna sementara tombol "Isi semua" setelah diklik (selesai / peringatan).
        // Warna asli tombol disimpan di atribut data-warna, jadi bisa dilepas lalu dikembalikan.
        const WARNA_TOMBOL = {
            done: 'bg-green-100 border-green-300 text-green-700',
            warn: 'bg-amber-100 border-amber-300 text-amber-700',
        };

        function kelasList(str) {
            return String(str || '').split(' ').filter(Boolean);
        }

        function tandaiTombol(btn, teks, status) {
            if (!btn.dataset.teksAsli) btn.dataset.teksAsli = btn.textContent.trim();
            const warnaAsli = kelasList(btn.dataset.warna);
            const warnaBaru = kelasList(WARNA_TOMBOL[status]);

            btn.textContent = teks;
            btn.classList.remove(...warnaAsli, ...kelasList(WARNA_TOMBOL.done), ...kelasList(WARNA_TOMBOL.warn));
            btn.classList.add(...warnaBaru);

            clearTimeout(btn._isiTimer);
            btn._isiTimer = setTimeout(function () {
                btn.textContent = btn.dataset.teksAsli;
                btn.classList.remove(...warnaBaru);
                btn.classList.add(...warnaAsli);
            }, 1400);
        }

        function setPengRiil(row, json) {
            const btn = row.querySelector('.peng-riil-open-btn');
            const valueInput = row.querySelector('input.col-peng_riil');
            const detailField = row.querySelector('.peng-riil-detail-field');
            if (!btn || !valueInput || !detailField) return;
            let entries = [];
            try { entries = JSON.parse(json || '[]') || []; } catch (e) { entries = []; }
            const total = entries.reduce(function (sum, e) { return sum + (parseInt(e.value, 10) || 0); }, 0);
            const teks = JSON.stringify(entries);
            btn.dataset.detail = teks;
            detailField.value = teks;
            valueInput.value = total;
            btn.querySelector('.peng-riil-display').textContent = total ? 'Rp ' + formatRupiah(String(total)) : 'Isi Peng. Riil';
            btn.querySelector('.peng-riil-sub').textContent = entries.length > 1
                ? entries.length + ' item'
                : (entries.length === 1 ? (entries[0].mode === 'sbm' ? 'SBM' : 'Manual') : '');
        }

        // Salin seluruh isian satu baris ke baris lain
        function salinBaris(src, dst) {
            const sm = src.querySelector('.tgl-mulai'), ss = src.querySelector('.tgl-selesai');
            const dm = dst.querySelector('.tgl-mulai'), ds = dst.querySelector('.tgl-selesai');
            if (sm && ss && dm && ds) {
                dm.value = sm.value;
                ds.value = ss.value;
                ds.min = sm.value || AGENDA_MULAI;
            }
            SIMPLE_COLS.forEach(function (col) {
                if (col === 'peng_riil') return;
                const a = src.querySelector('input.col-' + col), b = dst.querySelector('input.col-' + col);
                if (a && b) b.value = formatRupiah(a.value);
            });
            const detail = src.querySelector('.peng-riil-detail-field');
            if (detail) setPengRiil(dst, detail.value);

            if (src.dataset.manual === '1') {
                LUMPSUM_FIELDS.forEach(function (f) {
                    const a = src.querySelector('.col-' + f.hari), b = dst.querySelector('.col-' + f.hari);
                    if (a && b) b.value = onlyDigits(a.value).slice(0, 2);
                });
                setMode(dst, true);
            } else {
                setMode(dst, false);
            }
            syncRowDays(dst);
        }

        document.querySelectorAll('tr.isi-massal-row').forEach(function (fill) {
            const group = fill.dataset.group;

            // Input nominal di baris isi massal: digit saja, format titik saat keluar
            fill.querySelectorAll('.isi-rupiah').forEach(function (input) {
                input.addEventListener('focus', function () { input.value = onlyDigits(input.value); });
                input.addEventListener('input', function () { input.value = onlyDigits(input.value); });
                input.addEventListener('blur', function () { input.value = formatRupiah(input.value); });
            });
            fill.querySelectorAll('.isi-hari').forEach(function (input) {
                input.addEventListener('input', function () { input.value = onlyDigits(input.value).slice(0, 2); });
            });

            // Enter di baris ini = Terapkan (jangan sampai form ikut tersubmit)
            fill.querySelectorAll('input').forEach(function (input) {
                input.addEventListener('keydown', function (e) {
                    if (e.key !== 'Enter') return;
                    e.preventDefault();
                    const td = input.closest('td');
                    const btn = td ? td.querySelector('[data-isi]:not([data-isi="hari-auto"])') : null;
                    if (btn) btn.click();
                });
            });

            fill.addEventListener('click', function (e) {
                const btn = e.target.closest('[data-isi]');
                if (!btn) return;
                // Berlaku untuk semua peserta di kedua grup
                const rows = Array.from(document.querySelectorAll('tr.peserta-row'));
                if (!rows.length) return;
                const aksi = btn.dataset.isi;

                if (aksi === 'salin-semua') {
                    rows.slice(1).forEach(function (r) { salinBaris(rows[0], r); });
                } else if (aksi === 'tanggal') {
                    let m = fill.querySelector('.isi-mulai').value;
                    let s = fill.querySelector('.isi-selesai').value;
                    if (!m || !s) { tandaiTombol(btn, 'Isi tanggal dulu', 'warn'); return; }
                    if (m > s) { const t = m; m = s; s = t; }
                    rows.forEach(function (r) {
                        const rm = r.querySelector('.tgl-mulai'), rs = r.querySelector('.tgl-selesai');
                        if (!rm || !rs) return;
                        rm.value = m;
                        rs.value = s;
                        rs.min = m;
                        syncRowDays(r);
                    });
                } else if (aksi === 'simple') {
                    const key = btn.dataset.key;
                    const src = fill.querySelector('.isi-rupiah[data-key="' + key + '"]');
                    if (!src || onlyDigits(src.value) === '') { tandaiTombol(btn, 'Isi angka dulu', 'warn'); return; }
                    const nilai = formatRupiah(src.value);
                    rows.forEach(function (r) {
                        const inp = r.querySelector('input.col-' + key);
                        if (inp) inp.value = nilai;
                    });
                } else if (aksi === 'peng_riil') {
                    const detail = rows[0].querySelector('.peng-riil-detail-field');
                    if (!detail || detail.value === '[]' || detail.value === '') {
                        tandaiTombol(btn, 'Isi baris 1 dulu', 'warn');
                        return;
                    }
                    rows.slice(1).forEach(function (r) { setPengRiil(r, detail.value); });
                } else if (aksi === 'hari') {
                    const aktif = Array.from(fill.querySelectorAll('[data-uh]'))
                        .filter(function (el) { return !el.classList.contains('hidden'); });
                    const adaIsi = aktif.some(function (el) { return onlyDigits(el.querySelector('.isi-hari').value) !== ''; });
                    if (!adaIsi) { tandaiTombol(btn, 'Isi jumlah hari dulu', 'warn'); return; }
                    rows.forEach(function (r) {
                        aktif.forEach(function (el) {
                            const src = el.querySelector('.isi-hari');
                            const dst = r.querySelector('.col-' + src.dataset.hari);
                            if (dst) dst.value = onlyDigits(src.value).slice(0, 2);
                        });
                        setMode(r, true);
                        segarkanBaris(r);
                    });
                } else if (aksi === 'hari-auto') {
                    rows.forEach(function (r) { setMode(r, false); syncRowDays(r); });
                } else {
                    return;
                }

                ['pns', 'nonpns'].forEach(recalcTotals);
                tandaiTombol(btn, '✓ Diterapkan ke ' + rows.length + ' orang', 'done');
            });
        });

        // Paste dari Excel/Spreadsheet: kalau yang di-paste berisi beberapa baris (atau kolom),
        // isinya disebar ke bawah mulai dari baris tempat paste, seperti di Excel.
        function inputBisaDiisi(row) {
            return Array.from(row.querySelectorAll('.rupiah-input:not([readonly]), .hari-input'))
                .filter(function (el) { return !el.closest('.hidden'); });
        }

        function nilaiSel(teks) {
            // "540.000", "Rp 540.000", "540000,00" -> 540000
            return onlyDigits(String(teks).trim().replace(/[.,]\d{1,2}$/, ''));
        }

        document.querySelectorAll('tr.peserta-row .rupiah-input:not([readonly]), tr.peserta-row .hari-input')
            .forEach(function (input) {
                input.addEventListener('paste', function (e) {
                    const data = (e.clipboardData || window.clipboardData);
                    const teks = data ? data.getData('text') : '';
                    if (!/[\t\n]/.test(teks.replace(/[\r\n]+$/, ''))) return; // satu nilai: paste biasa

                    e.preventDefault();
                    const row = input.closest('tr.peserta-row');
                    const rows = barisGrup(row.dataset.group);
                    const mulaiBaris = rows.indexOf(row);
                    const mulaiKolom = inputBisaDiisi(row).indexOf(input);
                    const baris = teks.replace(/\r/g, '').replace(/\n+$/, '').split('\n');

                    baris.forEach(function (line, i) {
                        const r = rows[mulaiBaris + i];
                        if (!r) return;
                        const target = inputBisaDiisi(r);
                        line.split('\t').forEach(function (sel, j) {
                            const el = target[mulaiKolom + j];
                            if (!el) return;
                            const v = nilaiSel(sel);
                            if (el.classList.contains('hari-input')) {
                                el.value = v.slice(0, 2);
                                setMode(r, true);
                            } else {
                                el.value = el === document.activeElement ? v : formatRupiah(v);
                            }
                        });
                        segarkanBaris(r);
                    });
                    recalcTotals(row.dataset.group);
                });
            });

        // sebelum submit, pastikan value yang dikirim adalah angka polos
        document.getElementById('peserta-form').addEventListener('submit', function () {
            document.querySelectorAll('.rupiah-input, .hari-input').forEach(function (input) {
                input.value = onlyDigits(input.value);
            });
        });
    </script>
    <script>
        // Total keseluruhan di bar simpan: dijumlah dari sel Subtotal yang tampil (tfoot), diperbarui saat subtotal berubah.
        (function () {
            const angka = (t) => parseInt(String(t || '').replace(/[^\d]/g, ''), 10) || 0;
            const rp = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
            const sel = 'tfoot td[data-group][data-col]:not(.hidden)';
            function hitung() {
                const t = { pns: 0, nonpns: 0 };
                document.querySelectorAll(sel).forEach((td) => { if (td.dataset.group in t) t[td.dataset.group] += angka(td.textContent); });
                document.getElementById('grand-pns').textContent = rp(t.pns);
                document.getElementById('grand-nonpns').textContent = rp(t.nonpns);
                document.getElementById('grand-total').textContent = rp(t.pns + t.nonpns);
            }
            let antre = null;
            const jadwal = () => { clearTimeout(antre); antre = setTimeout(hitung, 60); };
            document.querySelectorAll('tfoot').forEach((tf) => new MutationObserver(jadwal).observe(tf, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['class'] }));
            document.getElementById('peserta-form').addEventListener('input', jadwal);
            document.getElementById('peserta-form').addEventListener('change', jadwal);
            window.addEventListener('load', hitung);
            hitung();
        })();
    </script>
</x-app-layout>
