<x-app-layout title="Detail Disposisi">
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Disposisi</h2>
            <a href="{{ route('disposisi.index') }}"
                class="inline-flex flex-none items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                {{ $bolehTeruskan ? 'Semua disposisi' : 'Kalender disposisi' }}
            </a>
        </div>
    </x-slot>

    @php
        $badgeSifat = [
            'biasa' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'segera' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'sangat_segera' => 'bg-red-50 text-red-700 ring-red-200',
            'rahasia' => 'bg-purple-50 text-purple-700 ring-purple-200',
        ];
        $tgl = fn($d) => $d ? $d->translatedFormat('d M Y') : '–';

        // Gaya input, sama dengan form input surat
        $dasar = 'block w-full rounded-xl bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 border shadow-none outline-none transition focus:ring-4';
        $normal = 'border-slate-300 hover:border-slate-400 focus:border-blue-500 focus:ring-blue-100';
        $salah = 'border-red-400 focus:border-red-500 focus:ring-red-100';
        $lbl = 'block text-sm font-medium text-slate-700 mb-2';
        $galat = 'mt-1.5 text-sm text-red-600';
        $wajib = '<span class="text-red-500" aria-hidden="true">*</span>';

        // Form mana yang dibuka lagi setelah validasi gagal
        $formLama = in_array(old('_aksi'), ['teruskan', 'selesai'], true) ? old('_aksi') : '';
        $idLama = (int) old('_disposisi');

        $selesai = $surat->status === 'selesai';

        // Eselon II tidak perlu mengisi laporan tindak lanjut (untuk sekarang)
        $bolehSelesai = auth()->user()->role !== \App\Models\User::ROLE_ESELON2;
    @endphp

    <div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">

        {{-- ============ Tindakan saya (lebar penuh di atas) ============ --}}
        @foreach ($milikSaya as $m)
            @php
                $formIni = $idLama === $m->id;
                // Tanpa instruksi = permohonan dari TU ke Eselon II; berisi instruksi = penunjukan ke bawahan
                $permohonan = $m->permohonan;
                $edit = $m->status === 'diteruskan';
                // Form tertutup saat halaman dibuka; baru terbuka kalau tombol diklik
                // atau form ini baru gagal validasi (dibuka lagi supaya error terlihat)
                $aksiAwal = $formIni ? $formLama : '';
            @endphp
            <section x-data="{ aksi: @js($aksiAwal) }"
                class="rounded-2xl border border-slate-200 border-t-4 border-t-blue-600 bg-white shadow-sm">

                {{-- Kepala + tindakan, satu baris padat --}}
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                    <div class="flex min-w-0 flex-1 items-center gap-3.5">
                        <x-avatar :user="$m->dari" class="h-10 w-10 text-xs" />
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide text-blue-700 ring-1 ring-inset ring-blue-100">
                                    {{ $permohonan ? 'Permohonan disposisi' : 'Penunjukan disposisi' }}
                                </span>
                                @if ($m->batas_waktu)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $m->terlambat ? 'bg-red-50 text-red-700 ring-red-200' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">
                                        Batas {{ $m->batas_waktu->translatedFormat('d M Y') }}{{ $m->terlambat ? ' · terlambat' : '' }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 truncate text-[15px] text-slate-700">
                                {{ $permohonan ? 'Diajukan oleh' : 'Ditunjuk oleh' }}
                                <span class="font-semibold text-slate-900">{{ $m->dari?->name ?? '-' }}</span>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-500">{{ $surat->perihal }}</span>
                            </p>
                        </div>
                    </div>

                    {{-- Tombol tindakan kecil --}}
                    <div class="flex flex-none gap-2">
                        @if ($bolehTeruskan)
                            <button type="button" @click="aksi = aksi === 'teruskan' ? '' : 'teruskan'"
                                :class="aksi === 'teruskan' ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white text-slate-800 hover:bg-blue-50'"
                                class="inline-flex items-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                                {{ $edit ? 'Ubah disposisi' : 'Teruskan' }}
                            </button>
                        @endif

                        @if ($bolehSelesai)
                            <button type="button" @click="aksi = aksi === 'selesai' ? '' : 'selesai'"
                                :class="aksi === 'selesai' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-slate-800 hover:bg-emerald-50'"
                                class="inline-flex items-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 13l4 4L19 7" />
                                </svg>
                                Selesaikan
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Instruksi / catatan: hanya tampil kalau ada isinya --}}
                @if ((!$permohonan && count($m->instruksi_label)) || $m->catatan)
                    <div class="space-y-2 border-t border-slate-100 px-4 py-3">
                        @if (!$permohonan && count($m->instruksi_label))
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-xs font-semibold text-slate-500">Instruksi untuk Anda:</span>
                                @foreach ($m->instruksi_label as $ins)
                                    <span
                                        class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-100">{{ $ins }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if ($m->catatan)
                            <p
                                class="whitespace-pre-line rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                {{ $m->catatan }}</p>
                        @endif
                    </div>
                @endif

                {{-- Form teruskan (mode ubah kalau sudah pernah diteruskan) --}}
                @if ($bolehTeruskan)
                    @php
                        $idPenerima = fn($c) => $c->pluck('kepada_user_id')->map(fn($i) => (int) $i);
                        $anakSaya = $surat->disposisi->where('parent_id', $m->id);
                        $anakBisaUbah = $anakSaya->whereIn('status', ['baru', 'dibaca']);
                        $acuan = $anakBisaUbah->first() ?? $anakSaya->first();
                        $awal = $edit ? [
                            'kepada' => $idPenerima($anakBisaUbah)->values()->all(),
                            'instruksi' => (array) ($acuan?->instruksi ?? []),
                            'catatan' => $acuan?->catatan,
                            'batas_waktu' => $acuan?->batas_waktu?->format('Y-m-d'),
                        ] : [];
                        // Terkunci: sudah punya disposisi dan bukan penerima yang masih bisa saya ubah
                        $sudahDapat = $idPenerima($surat->disposisi)->diff($idPenerima($anakBisaUbah))->values()->all();
                        $barusan = session()->hasOldInput();
                    @endphp

                    <form x-show="aksi === 'teruskan'" x-cloak method="POST"
                        action="{{ $edit ? route('disposisi.teruskan.ubah', $m) : route('disposisi.teruskan', $m) }}"
                        class="space-y-4 border-t border-slate-100 p-4">
                        @csrf
                        @if ($edit) @method('PUT') @endif
                        <input type="hidden" name="_aksi" value="teruskan">
                        <input type="hidden" name="_disposisi" value="{{ $m->id }}">

                        @if ($edit)
                            <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                Disposisi ini sudah Anda teruskan. Lepas pilihan untuk menarik penerima (hanya yang belum
                                memproses), atau pilih penerima baru untuk menambahkan.
                            </p>
                        @endif

                        <div class="grid gap-4 lg:grid-cols-2">
                            @if (auth()->user()->role === \App\Models\User::ROLE_ESELON2)
                                <label class="flex min-h-[3.25rem] w-full cursor-pointer items-center justify-between gap-4 rounded-lg border border-slate-300 bg-white px-4 py-2.5 transition hover:border-blue-300 lg:mt-7">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-slate-900">Saya ikut hadir / menangani</span>
                                        <span class="block truncate text-xs text-slate-500">Anda tetap tercatat bersama staf yang ditunjuk</span>
                                    </span>
                                    <input type="checkbox" name="ikut" value="1" @checked($barusan ? old('ikut') : $m->ikut)
                                        class="h-5 w-5 flex-none rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            @endif

                            @include('disposisi._iku', [
                                'ikuDaftar' => $ikuDaftar ?? collect(),
                                'ikuNilai' => $surat->iku_id ?: ($surat->non_iku ? 'non' : ''),
                                'ikuWajib' => !$surat->iku_id && !$surat->non_iku,
                                'ikuId' => 'iku-' . $m->id,
                                'ikuGalat' => $formIni,
                            ])
                        </div>

                        @include('disposisi._tujuan', [
                            'idForm' => 'teruskan-' . $m->id,
                            'sudahDapat' => $sudahDapat,
                            'awal' => $awal,
                            'pakaiOld' => $formIni,
                            'edit' => $edit,
                            'tombol' => $edit ? 'Simpan perubahan' : 'Kirim disposisi',
                        ])
                    </form>
                @endif

                {{-- Form selesai (tidak untuk Eselon II) --}}
                @if ($bolehSelesai)
                    <form x-show="aksi === 'selesai'" x-cloak method="POST"
                        action="{{ route('disposisi.selesai', $m) }}" enctype="multipart/form-data"
                        class="space-y-4 border-t border-slate-100 p-4">
                        @csrf
                        <input type="hidden" name="_aksi" value="selesai">
                        <input type="hidden" name="_disposisi" value="{{ $m->id }}">
                        <div>
                            <label for="laporan-{{ $m->id }}" class="{{ $lbl }}">Laporan tindak lanjut
                                {!! $wajib !!}</label>
                            <textarea id="laporan-{{ $m->id }}" name="laporan" rows="3"
                                class="{{ $dasar }} {{ $formIni && $errors->has('laporan') ? $salah : $normal }}"
                                placeholder="Apa yang sudah dikerjakan atau hasilnya">{{ $formIni ? old('laporan') : '' }}</textarea>
                            @if ($formIni)
                                @error('laporan')
                                <p class="{{ $galat }}">{{ $message }}</p> @enderror
                            @endif
                        </div>
                        <div>
                            <label for="link-{{ $m->id }}" class="{{ $lbl }}">Link Google Drive <span
                                    class="font-normal text-slate-400">(opsional)</span></label>
                            <input id="link-{{ $m->id }}" type="url" name="laporan_link" inputmode="url"
                                value="{{ $formIni ? old('laporan_link') : '' }}"
                                placeholder="https://drive.google.com/…"
                                class="{{ $dasar }} {{ $formIni && $errors->has('laporan_link') ? $salah : $normal }}">
                            <p class="mt-1 text-xs text-slate-500">Pastikan akses link diatur "Siapa saja yang memiliki link" atau dibagikan ke atasan.</p>
                            @if ($formIni)
                                @error('laporan_link')
                                <p class="{{ $galat }}">{{ $message }}</p> @enderror
                            @endif
                        </div>
                        <div>
                            <label for="file-{{ $m->id }}" class="{{ $lbl }}">Lampiran <span
                                    class="font-normal text-slate-400">(opsional, maks 10 MB; teks PDF otomatis dibaca)</span></label>
                            <input id="file-{{ $m->id }}" type="file" name="file"
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                data-baca-url="{{ route('disposisi.baca-lampiran') }}"
                                data-target="laporan-{{ $m->id }}" data-status="baca-status-{{ $m->id }}"
                                class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-emerald-50 file:px-4 file:py-3 file:text-sm file:font-medium file:text-emerald-700 hover:file:bg-emerald-100">
                            <p id="baca-status-{{ $m->id }}" class="mt-1.5 hidden text-xs" role="status" aria-live="polite"></p>
                            @if ($formIni)
                                @error('file')
                                <p class="{{ $galat }}">{{ $message }}</p> @enderror
                            @endif
                        </div>
                        @if ($m->status === 'diteruskan')
                            <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                Disposisi ini sudah Anda teruskan. Menyelesaikan berarti Anda menutup bagian Anda.
                            </p>
                        @endif
                        <div class="flex justify-end">
                            <button
                                class="inline-flex h-11 items-center justify-center rounded-xl bg-emerald-600 px-8 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-200">Tandai
                                selesai</button>
                        </div>
                    </form>
                @endif
            </section>
        @endforeach

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            {{-- ============ Kiri: data surat + posisi ============ --}}
            <div class="min-w-0 space-y-6">

                {{-- Data surat --}}
                <section class="rounded-2xl border border-slate-200 bg-white" aria-labelledby="judul-surat">
                    <header class="border-b border-slate-100 px-6 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $badgeSifat[$surat->sifat] ?? $badgeSifat['biasa'] }}">{{ $surat->sifat_label }}</span>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $selesai ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-blue-50 text-blue-700 ring-blue-200' }}">
                                <span
                                    class="h-1.5 w-1.5 rounded-full {{ $selesai ? 'bg-emerald-500' : 'bg-blue-500' }}"></span>
                                {{ $selesai ? 'Selesai' : 'Proses' }}
                            </span>
                        </div>
                        <h3 id="judul-surat"
                            class="mt-3 text-base font-semibold leading-snug text-slate-900 break-words">
                            {{ $surat->perihal }}</h3>
                    </header>

                    <dl class="divide-y divide-slate-100 px-6 text-sm">
                        @foreach ([
                                'Nomor surat' => $surat->nomor_surat,
                                'Asal surat' => $surat->asal_surat,
                                'Tanggal surat' => $tgl($surat->tanggal_surat),
                                'Diterima' => $tgl($surat->tanggal_terima),
                                'Nomor agenda' => $surat->nomor_agenda ?: '–',
                                'Lampiran' => $surat->lampiran ?: '–',
                                'IKU' => $ikuSurat
                                    ? 'IKU ' . $ikuSurat->nomor . ' · ' . $ikuSurat->nama . ($ikuSurat->sasaran ? ' (' . $ikuSurat->sasaran->kode . ')' : '')
                                    : ($surat->non_iku ? 'Non-IKU' : 'Belum ditentukan'),
                                'Jadwal' => $surat->tanggal_kegiatan
                                    ? ($surat->tanggal_selesai ? $surat->rentang_label : $tgl($surat->tanggal_kegiatan)) . ($surat->waktu_label ? ', ' . $surat->waktu_label : '') . ($surat->tempat ? ' · ' . $surat->tempat : '')
                                    : '–',
                                'Dicatat oleh' => ($surat->pembuat?->name ?? '-') . ($surat->unit ? ' · ' . $surat->unit->nama : ''),
                            ] as $k => $v)
                                <div class="flex gap-4 py-2.5">
                                    <dt class="w-28 shrink-0 text-slate-500">{{ $k }}</dt>
                                    <dd class="min-w-0 break-words text-slate-900">{{ $v }}</dd>
                                </div>
                        @endforeach
                    </dl>

                    {{-- Aksi surat --}}
                    <div class="space-y-2 border-t border-slate-100 px-6 py-4">
                        @if ($surat->link_berkas)
                            <a href="{{ $surat->link_berkas }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200">
                                Buka PDF surat
                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M10 6H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4M14 4h6v6M20 4 10 14" />
                                </svg>
                            </a>
                        @elseif ($surat->file_path)
                            <a href="{{ route('disposisi.berkas', $surat) }}" target="_blank"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200">
                                Lihat file surat
                                @if ($surat->file_name)
                                    <span
                                        class="max-w-[8rem] truncate text-xs font-normal text-blue-100">{{ $surat->file_name }}</span>
                                @endif
                            </a>
                        @endif

                        <a href="{{ route('disposisi.lembar', $surat) }}" target="_blank"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-200">
                            <svg class="h-4 w-4 text-red-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" />
                                <path d="M14 3v5h5" />
                            </svg>
                            Lembar disposisi (PDF)
                        </a>

                        @if (($bolehUbah ?? false) || $bolehHapus)
                            <div class="flex gap-2">
                                @if ($bolehUbah ?? false)
                                    <a href="{{ route('disposisi.edit', $surat) }}"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-200">
                                        <svg class="h-4 w-4 text-blue-600" xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9" />
                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z" />
                                        </svg>
                                        Ubah
                                    </a>
                                @endif
                                @if ($bolehHapus)
                                    <form method="POST" action="{{ route('disposisi.destroy', $surat) }}" class="flex-1" id="hapus-surat-{{ $surat->id }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="confirmDelete('hapus-surat-{{ $surat->id }}', 'surat ini beserta seluruh disposisinya')"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-red-100">
                                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <path
                                                    d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6" />
                                            </svg>
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Posisi surat --}}
                @php
                    // Eselon II yang menandai "ikut" saat meneruskan
                    $ikutSerta = $surat->disposisi()->with('kepada.unit')->where('ikut', true)->get();
                @endphp
                <section class="rounded-2xl border border-slate-200 bg-white" aria-labelledby="judul-posisi">
                    <header class="border-b border-slate-100 px-6 py-4">
                        <h3 id="judul-posisi" class="text-base font-semibold text-slate-900">Posisi surat sekarang</h3>
                        <p class="text-xs text-slate-500">Penerima yang belum meneruskan atau menyelesaikan.</p>
                    </header>
                    <ul class="divide-y divide-slate-100 px-6">
                        @forelse ($posisi as $d)
                            <li class="flex items-center gap-3 py-3">
                                <x-avatar :user="$d->kepada" class="h-9 w-9 text-xs" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $d->kepada?->name ?? '-' }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500">{{ $d->kepada?->unit?->nama }}</p>
                                </div>
                                <span
                                    class="flex-none rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $d->status === 'baru' ? 'bg-red-50 text-red-700 ring-red-200' : 'bg-amber-50 text-amber-700 ring-amber-200' }}">{{ $d->status_label }}</span>

                                {{-- Batalkan: hanya pengirim, selama penerima belum meneruskan/menyelesaikan --}}
                                @if ((int) $d->dari_user_id === (int) auth()->id() && in_array($d->status, ['baru', 'dibaca'], true))
                                    <form method="POST" action="{{ route('disposisi.batalkan', $d) }}" class="flex-none"
                                        data-konfirmasi="{{ json_encode(['judul' => 'Batalkan disposisi?', 'pesan' => 'Disposisi ke ' . ($d->kepada?->name ?? 'penerima') . ' akan dibatalkan dan penerima tidak lagi melihatnya.', 'varian' => 'merah', 'teksOk' => 'Ya, batalkan']) }}"
                                        onsubmit="return window.konfirmasiForm(event, this)">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-600 transition hover:bg-red-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-red-100">Batalkan</button>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="flex items-center gap-2 py-4 text-sm text-emerald-700">
                                <svg class="h-5 w-5 flex-none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                    fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm4.7 7.7a1 1 0 0 0-1.4-1.4L10.5 13.1l-1.8-1.8a1 1 0 1 0-1.4 1.4l2.5 2.5a1 1 0 0 0 1.4 0l5.5-5.5Z"
                                        clip-rule="evenodd" />
                                </svg>
                                Semua disposisi sudah ditindaklanjuti.
                            </li>
                        @endforelse
                    </ul>

                    {{-- Eselon II yang ikut bersama staf --}}
                    @if ($ikutSerta->isNotEmpty())
                        <div class="border-t border-slate-100 px-6 py-3">
                            <p class="mb-2 text-xs font-medium text-slate-500">Ikut serta bersama staf</p>
                            <ul class="space-y-2">
                                @foreach ($ikutSerta as $d)
                                    <li class="flex items-center gap-3">
                                        <x-avatar :user="$d->kepada" class="h-8 w-8 text-xs" />
                                        <p class="min-w-0 flex-1 truncate text-sm font-medium text-slate-900">
                                            {{ $d->kepada?->name ?? '-' }}</p>
                                        <span
                                            class="flex-none rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-200">Ikut</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            </div>

            {{-- ============ Kanan: feedback + alur ============ --}}
            <div class="min-w-0 space-y-6 lg:col-span-2">

                {{-- Feedback --}}
                <section class="rounded-2xl border border-slate-200 bg-white" aria-labelledby="judul-feedback">
                    <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                        <div>
                            <h3 id="judul-feedback" class="text-base font-semibold text-slate-900">Feedback</h3>
                            <p class="text-xs text-slate-500">Tanggapan dari penerima maupun pengirim disposisi.</p>
                        </div>
                        @if ($surat->feedback->count())
                            <span
                                class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{{ $surat->feedback->count() }}</span>
                        @endif
                    </header>

                    <div class="space-y-4 p-6">
                        <ul class="space-y-3">
                            @forelse ($surat->feedback as $f)
                                @php $punyaSaya = (int) $f->user_id === (int) auth()->id(); @endphp
                                <li class="flex gap-3">
                                    <x-avatar :user="$f->user" class="h-9 w-9 text-xs" />
                                    <div
                                        class="min-w-0 flex-1 rounded-xl border px-4 py-3 {{ $punyaSaya ? 'border-blue-100 bg-blue-50/60' : 'border-slate-100 bg-slate-50' }}">
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 text-xs">
                                            <span class="font-semibold text-slate-900">{{ $f->user?->name ?? '-' }}
                                                @if ($f->user?->unit?->nama)
                                                    <span class="font-normal text-slate-400">· {{ $f->user->unit->nama }}</span>
                                                @endif
                                            </span>
                                            <span
                                                class="text-slate-400">{{ $f->created_at?->translatedFormat('d M Y H:i') }}</span>
                                        </div>
                                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $f->isi }}</p>
                                    </div>
                                </li>
                            @empty
                                <li
                                    class="rounded-lg border border-dashed border-slate-300 px-4 py-4 text-center text-sm text-slate-500">
                                    Belum ada feedback.</li>
                            @endforelse
                        </ul>

                        <form method="POST" action="{{ route('disposisi.feedback', $surat) }}"
                            class="space-y-3 border-t border-slate-100 pt-4"
                            onsubmit="if(this.dataset.terkirim==='1'){return false;} if(!this.checkValidity()){return true;} this.dataset.terkirim='1'; var b=this.querySelector('button'); b.disabled=true; b.style.opacity='.6'; b.textContent='Mengirim…';">
                            @csrf
                            <label for="isi-feedback" class="sr-only">Tulis feedback</label>
                            <textarea id="isi-feedback" name="isi" rows="2" required maxlength="2000"
                                class="{{ $dasar }} {{ $errors->has('isi') ? $salah : $normal }}"
                                placeholder="Tulis feedback, mis. siap hadir, sudah ditindaklanjuti, atau perlu data tambahan">{{ old('isi') }}</textarea>
                            @error('isi')
                            <p class="{{ $galat }}">{{ $message }}</p> @enderror
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span></span>
                                <button
                                    class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-300">Kirim
                                    feedback</button>
                            </div>
                        </form>
                    </div>
                </section>

                {{-- Alur disposisi --}}
                <section class="rounded-2xl border border-slate-200 bg-white" aria-labelledby="judul-alur">
                    <header class="border-b border-slate-100 px-6 py-4">
                        <h3 id="judul-alur" class="text-base font-semibold text-slate-900">Alur disposisi</h3>
                        <p class="text-xs text-slate-500">Urutan dari pencatat surat sampai penerima terakhir.</p>
                    </header>
                    <div class="p-6">
                        @if (count($pohon))
                            <ul class="space-y-3">
                                @foreach ($pohon as $n)
                                    @include('disposisi._node', ['n' => $n])
                                @endforeach
                            </ul>
                        @else
                            <p
                                class="rounded-lg border border-dashed border-slate-300 px-4 py-4 text-center text-sm text-slate-500">
                                Belum ada disposisi.</p>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
    <script>
        // Lampiran dipilih -> AI membaca isinya dan menuliskannya ke kolom "Laporan tindak lanjut" (bisa diedit).
        document.addEventListener('change', async function (e) {
            const input = e.target;
            if (!input.matches || !input.matches('input[type=file][data-baca-url]')) return;
            const status = document.getElementById(input.dataset.status);
            const area = document.getElementById(input.dataset.target);
            const file = input.files && input.files[0];
            const tampil = (pesan, warna) => { status.textContent = pesan; status.className = 'mt-1.5 text-xs ' + warna; };
            if (!file) { status.className = 'hidden'; return; }
            if (!/\.(pdf|jpe?g|png)$/i.test(file.name)) { tampil('Format ini tidak dibaca otomatis (hanya PDF, JPG, PNG). Silakan ketik laporan.', 'text-slate-500'); return; }

            tampil('AI sedang membaca lampiran…', 'text-blue-600');
            input.disabled = true;
            try {
                const fd = new FormData();
                fd.append('file', file);
                const res = await fetch(input.dataset.bacaUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '', 'Accept': 'application/json' },
                    body: fd,
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.teks) {
                    tampil(json.galat || 'Lampiran tidak bisa dibaca. Silakan ketik laporan.', 'text-amber-700');
                } else {
                    const lama = area.value.trim();
                    area.value = (lama ? lama + '\n\n' : '') + json.teks;
                    area.dispatchEvent(new Event('input', { bubbles: true }));
                    tampil('Isi lampiran sudah dituliskan ke laporan. Periksa dan edit bila perlu.', 'text-emerald-700');
                }
            } catch (err) {
                tampil('Gagal menghubungi server. Silakan ketik laporan.', 'text-amber-700');
            } finally {
                input.disabled = false;
            }
        });
    </script>
    <script>
        /* Konfirmasi form memakai dialog aplikasi (bukan confirm bawaan browser); data di atribut data-konfirmasi */
        window.konfirmasiForm = window.konfirmasiForm || function (ev, form) {
            if (form.dataset.sudahOk === '1') return true;
            ev.preventDefault();
            let o = {};
            try { o = JSON.parse(form.dataset.konfirmasi || '{}'); } catch (e) {}
            const jalan = window.appDialog ? window.appDialog.confirm(o) : Promise.resolve(window.confirm(o.judul || 'Lanjutkan?'));
            jalan.then(function (ok) {
                if (ok) { form.dataset.sudahOk = '1'; form.submit(); }
            });
            return false;
        };
    </script>
</x-app-layout>
