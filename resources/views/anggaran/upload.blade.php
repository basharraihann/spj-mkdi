<x-app-layout title="Upload Anggaran">

    @php
        // Semua waktu ditampilkan dalam WIB (Asia/Jakarta), apa pun zona waktu aplikasi.
        $wib = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Asia/Jakarta')->locale('id') : null;
        $active = $uploads->firstWhere('is_active', true);
        $activeAt = $active ? $wib($active->created_at) : null;
        $ikonUpload = 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5';
        $rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    @endphp

    <style>
        .up-dz { transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease; }
        .up-dz.is-drag { border-color: #2563eb; background-color: #eff6ff; box-shadow: 0 0 0 4px rgb(37 99 235 / .12); }
        .up-dz:focus-within { border-color: #2563eb; box-shadow: 0 0 0 3px rgb(37 99 235 / .15); }
        .up-dz .up-dz-ikon { transition: transform .2s cubic-bezier(.32, .72, 0, 1); }
        .up-dz:hover .up-dz-ikon, .up-dz.is-drag .up-dz-ikon { transform: translateY(-3px); }
        .up-langkah { counter-increment: langkah; }
        .up-nomor { display: grid; place-items: center; width: 22px; height: 22px; flex: none; border-radius: 9999px; font-size: 11px; font-weight: 700; color: #1d4ed8; background: #dbeafe; }
        .up-nomor.is-ok { color: #fff; background: #10b981; }
        @media (prefers-reduced-motion: reduce) { .up-dz, .up-dz .up-dz-ikon { transition: none; } }
    </style>

    <x-halaman-kartu judul="Upload Data Anggaran"
        keterangan="Perbarui Laporan Ketersediaan Dana dari SAKTI. Begitu berhasil diproses, datanya langsung aktif di Monitor."
        :ikon="$ikonUpload">
        <x-slot:aksi>
            <a href="{{ route('anggaran.index') }}"
                class="inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Monitor Anggaran
            </a>
        </x-slot:aksi>

        @if (session('success'))
            <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-3 sm:gap-4 xl:grid-cols-5">

            {{-- ===== Form upload ===== --}}
            <section class="rounded-xl border border-slate-200 bg-white xl:col-span-3">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <span class="h-4 w-1 rounded-full bg-blue-600" aria-hidden="true"></span>
                        <h3 class="text-sm font-semibold text-slate-900">Perbarui data</h3>
                    </div>
                    <span class="text-[11px] text-slate-400">Laporan Ketersediaan Dana Detail · SAKTI</span>
                </div>

                <form id="up-form" action="{{ route('anggaran.upload.store') }}" method="POST" enctype="multipart/form-data"
                    class="space-y-5 px-4 py-4 sm:px-5 sm:py-5">
                    @csrf

                    {{-- Langkah 1: file --}}
                    <div>
                        <div class="mb-2 flex items-center gap-2">
                            <span class="up-nomor" id="up-nomor-1">1</span>
                            <span class="text-sm font-medium text-slate-800">Pilih file laporan</span>
                        </div>

                        <label id="up-dz" for="up-file"
                            class="up-dz flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-gradient-to-b from-slate-50 to-white px-6 py-9 text-center hover:border-blue-400 hover:bg-blue-50/40">
                            <span class="up-dz-ikon grid h-12 w-12 place-items-center rounded-2xl bg-white text-blue-600 shadow-sm ring-1 ring-slate-200">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                                </svg>
                            </span>
                            <span class="mt-1 text-sm font-medium text-slate-700">Tarik file ke sini, atau <span class="text-blue-600 underline decoration-blue-300 underline-offset-2">pilih dari komputer</span></span>
                            <span class="text-xs text-slate-400">Format .xlsx atau .xls, maksimal 20 MB</span>
                            <input id="up-file" type="file" name="file" accept=".xlsx,.xls" required class="sr-only">
                        </label>

                        {{-- File terpilih --}}
                        <div id="up-chosen" class="hidden items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/50 px-3.5 py-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-white text-emerald-600 ring-1 ring-emerald-200">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p id="up-name" class="truncate text-sm font-medium text-slate-800"></p>
                                <p class="text-xs text-slate-500"><span id="up-size"></span> · siap diunggah</p>
                            </div>
                            <button type="button" id="up-clear"
                                class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-800">Ganti file</button>
                        </div>

                        <p id="up-err" class="mt-2 hidden text-sm text-red-600" role="alert"></p>
                        @error('file')
                            <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Langkah 2: tanggal --}}
                    <div>
                        <div class="mb-2 flex items-center gap-2">
                            <span class="up-nomor" id="up-nomor-2">2</span>
                            <label for="up-tgl" class="text-sm font-medium text-slate-800">Tanggal laporan <span class="text-red-500">*</span></label>
                        </div>
                        <div class="sm:max-w-xs">
                            <input id="up-tgl" type="date" name="per_tanggal" value="{{ old('per_tanggal') }}" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">Tanggal kamu menarik laporan dari SAKTI. Dipakai buat menandai data MAK dan sisa anggarannya.</p>
                        @error('per_tanggal')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-xs text-slate-500">
                            <svg class="h-4 w-4 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                            </svg>
                            Tenang, kalau gagal diproses, data yang aktif tetap aman.
                        </p>
                        <button id="up-submit" type="submit"
                            class="inline-flex h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 disabled:cursor-progress disabled:opacity-80">
                            <svg id="up-ikon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonUpload }}" />
                            </svg>
                            <span id="up-spin" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                            <span id="up-label">Upload dan proses</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- ===== Data aktif ===== --}}
            <section class="flex flex-col rounded-xl border border-slate-200 bg-white xl:col-span-2">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <span class="h-4 w-1 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        <h3 class="text-sm font-semibold text-slate-900">Data aktif</h3>
                    </div>
                    @if ($active)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Dipakai di Monitor
                        </span>
                    @endif
                </div>

                @if ($active)
                    <div class="px-4 pt-4 sm:px-5">
                        <div class="rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 px-4 py-3.5 text-white shadow-sm">
                            <p class="text-[11px] font-medium uppercase tracking-wider text-blue-100">Total pagu</p>
                            <p class="mt-0.5 whitespace-nowrap text-xl font-bold tabular-nums sm:text-2xl xl:text-[1.4rem] 2xl:text-2xl">{{ $rp($active->total_pagu) }}</p>
                            <p class="mt-1 text-xs text-blue-100">{{ $active->periode ?: 'Periode belum terbaca' }} · {{ number_format($active->jumlah_item, 0, ',', '.') }} item</p>
                        </div>
                    </div>

                    <dl class="divide-y divide-slate-100 px-4 py-2 text-sm sm:px-5">
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500">Tanggal laporan</dt>
                            <dd class="text-right font-medium text-slate-800">
                                {{ $active->per_tanggal ? \Illuminate\Support\Carbon::parse($active->per_tanggal)->locale('id')->translatedFormat('j F Y') : '-' }}
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500">Diunggah</dt>
                            <dd class="text-right text-slate-800">
                                <span class="block font-medium">{{ $activeAt->translatedFormat('l, j F Y') }}</span>
                                <span class="block tabular-nums text-xs text-slate-500">{{ $activeAt->format('H:i') }} WIB · {{ $activeAt->diffForHumans() }}</span>
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500">Oleh</dt>
                            <dd class="text-right font-medium text-slate-800">{{ $active->uploader->name ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-auto border-t border-slate-100 px-4 py-3 sm:px-5">
                        <div class="flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-200/70">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-md bg-emerald-100 text-[10px] font-bold text-emerald-700">XLS</span>
                            <p class="min-w-0 flex-1 truncate text-xs text-slate-700" title="{{ $active->nama_file }}">{{ $active->nama_file }}</p>
                            @if ($active->file_path)
                                <a data-unduh href="{{ route('anggaran.upload.file', $active) }}"
                                    class="inline-flex shrink-0 items-center gap-1 rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                    Unduh
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="m-4 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center sm:m-5">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-white text-slate-400 ring-1 ring-slate-200">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                            </svg>
                        </span>
                        <p class="mt-3 text-sm font-medium text-slate-700">Belum ada data aktif nih</p>
                        <p class="mt-1 text-xs text-slate-500">Upload file pertama dari SAKTI, dan Monitor Anggaran siap dipakai.</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- ===== Riwayat upload ===== --}}
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex flex-col gap-1 border-b border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span class="h-4 w-1 rounded-full bg-slate-400" aria-hidden="true"></span>
                    <h3 class="text-sm font-semibold text-slate-900">Riwayat upload</h3>
                </div>
                <p class="text-[11.5px] text-slate-500">Waktu dalam WIB. Sistem menyimpan 5 upload terakhir; yang lebih lama dihapus otomatis beserta file aslinya.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] text-sm">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5 text-left">Waktu upload</th>
                            <th class="px-4 py-2.5 text-left">Periode</th>
                            <th class="px-4 py-2.5 text-left">File</th>
                            <th class="px-4 py-2.5 text-left">Oleh</th>
                            <th class="px-4 py-2.5 text-right">Item</th>
                            <th class="px-4 py-2.5 text-right">Total pagu</th>
                            <th class="px-4 py-2.5 text-left">Status</th>
                            <th class="px-5 py-2.5 text-right">File asli</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($uploads as $u)
                            @php $t = $wib($u->created_at); @endphp
                            <tr class="transition hover:bg-slate-50/70 {{ $u->is_active ? 'bg-blue-50/40' : '' }}">
                                <td class="whitespace-nowrap px-5 py-3 align-top">
                                    <span class="block font-medium text-slate-800">{{ $t->translatedFormat('l, j F Y') }}</span>
                                    <span class="block tabular-nums text-xs text-slate-500">{{ $t->format('H:i') }} WIB · {{ $t->diffForHumans() }}</span>
                                </td>
                                <td class="px-4 py-3 align-top text-slate-700">{{ $u->periode ?: '-' }}</td>
                                <td class="max-w-[320px] break-all px-4 py-3 align-top text-slate-700">{{ $u->nama_file }}</td>
                                <td class="px-4 py-3 align-top text-slate-700">{{ $u->uploader->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right align-top tabular-nums text-slate-700">{{ number_format($u->jumlah_item, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right align-top font-medium tabular-nums text-slate-800">{{ $rp($u->total_pagu) }}</td>
                                <td class="px-4 py-3 align-top">
                                    @if ($u->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-emerald-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Arsip</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right align-top">
                                    @if ($u->file_path)
                                        <a data-unduh href="{{ route('anggaran.upload.file', $u) }}"
                                            class="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                            </svg>
                                            Unduh
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">Tidak tersimpan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center">
                                    <p class="text-sm font-medium text-slate-600">Belum ada upload</p>
                                    <p class="mt-1 text-xs text-slate-400">Riwayatnya bakal muncul di sini setelah file pertama selesai diproses.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </x-halaman-kartu>

    <script>
        (function () {
            var form = document.getElementById('up-form');
            var file = document.getElementById('up-file');
            var tgl = document.getElementById('up-tgl');
            var dz = document.getElementById('up-dz');
            var chosen = document.getElementById('up-chosen');
            var nameEl = document.getElementById('up-name');
            var sizeEl = document.getElementById('up-size');
            var err = document.getElementById('up-err');
            var btn = document.getElementById('up-submit');
            var label = document.getElementById('up-label');
            var MAX = 20 * 1024 * 1024;
            var timerTahap = [];

            function fmtSize(b) {
                return b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
            }
            function showError(msg) {
                err.textContent = msg;
                err.classList.toggle('hidden', !msg);
            }
            function tandaiLangkah() {
                document.getElementById('up-nomor-1').classList.toggle('is-ok', !!file.files.length);
                document.getElementById('up-nomor-2').classList.toggle('is-ok', !!tgl.value);
            }
            function reset() {
                file.value = '';
                chosen.classList.add('hidden');
                chosen.classList.remove('flex');
                dz.classList.remove('hidden');
                showError('');
                tandaiLangkah();
            }
            function check() {
                var f = file.files[0];
                if (!f) { reset(); return; }
                if (!/\.(xlsx|xls)$/i.test(f.name)) { reset(); showError('File-nya harus .xlsx atau .xls, ya.'); return; }
                if (f.size > MAX) { reset(); showError('Ukuran file maksimal 20 MB.'); return; }
                showError('');
                nameEl.textContent = f.name;
                sizeEl.textContent = fmtSize(f.size);
                chosen.classList.remove('hidden');
                chosen.classList.add('flex');
                dz.classList.add('hidden');
                tandaiLangkah();
            }

            file.addEventListener('change', check);
            tgl.addEventListener('change', tandaiLangkah);
            tgl.addEventListener('input', tandaiLangkah);
            document.getElementById('up-clear').addEventListener('click', function () { reset(); file.click(); });

            ['dragenter', 'dragover'].forEach(function (ev) {
                dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('is-drag'); });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('is-drag'); });
            });
            dz.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files.length) {
                    file.files = e.dataTransfer.files;
                    check();
                }
            });

            // Saat upload: spinner di tombol, garis biru di atas tetap jalan, dan keterangan bertahap di bawah layar
            function sibuk(nyala) {
                btn.disabled = nyala;
                document.getElementById('up-spin').classList.toggle('hidden', !nyala);
                document.getElementById('up-ikon').classList.toggle('hidden', nyala);
                label.textContent = nyala ? 'Lagi diproses…' : 'Upload dan proses';
            }

            form.addEventListener('submit', function (e) {
                if (!file.files.length) { e.preventDefault(); showError('Pilih file Excel dulu, ya.'); dz.scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }
                if (btn.disabled) { e.preventDefault(); return; }
                sibuk(true);
                var info = window.spjInfo;
                if (info) info.tampil('Lagi ngunggah file, tunggu bentar ya…');
                timerTahap = [
                    setTimeout(function () { info && info.tampil('Lagi baca isi laporan dari SAKTI…'); }, 2500),
                    setTimeout(function () { info && info.tampil('Hampir beres, lagi nyimpen datanya…'); }, 9000),
                    setTimeout(function () { info && info.tampil('Filenya lumayan besar, sebentar lagi ya…'); }, 25000),
                ];
                // Jalan setelah garis loading bawaan (yang berhenti sendiri setelah 8 detik): ganti ke mode tanpa batas
                setTimeout(function () { window.spjLoading && window.spjLoading.mulai(); }, 0);
            });

            // Kembali lewat tombol Back: pulihkan tombol
            window.addEventListener('pageshow', function (e) {
                if (!e.persisted) return;
                timerTahap.forEach(clearTimeout);
                sibuk(false);
                window.spjInfo && window.spjInfo.tutup();
            });

            tandaiLangkah();
        })();
    </script>
</x-app-layout>
