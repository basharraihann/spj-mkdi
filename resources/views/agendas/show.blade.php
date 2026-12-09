<x-app-layout title="Detail Agenda">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight break-words">{{ $agenda->uraian_kegiatan }}</h2>
    </x-slot>

    @php
        // Opsi kirim memorandum (dipakai tombol di header card). Induk Jakarta: peserta agenda nyusul ikut dihitung.
        $pesertaMemo = $agenda->isJakarta() ? $agenda->kelompokJakarta()->flatMap(fn($a) => $a->pegawai) : $agenda->pegawai;
        $kirimMemoOpsi = [
            [
                'label' => 'Memorandum PNS',
                'key'   => 'agenda-' . $agenda->id . '-pns',
                'siap'  => !empty($agenda->mak) && !empty($agenda->nomor_memo_pns),
                'ada'   => $pesertaMemo->filter(fn($p) => ($p->status_kepegawaian ?? 'PNS') === 'PNS')->isNotEmpty(),
            ],
            [
                'label' => 'Memorandum Non PNS',
                'key'   => 'agenda-' . $agenda->id . '-non_pns',
                'siap'  => !empty($agenda->mak) && !empty($agenda->nomor_memo_non_pns),
                'ada'   => $pesertaMemo->filter(fn($p) => ($p->status_kepegawaian ?? 'PNS') === 'Non PNS')->isNotEmpty(),
            ],
        ];
        // Tahap alur memo: hanya draft / dikembalikan yang boleh dikirim (sama dengan MemoTahapService::kirim)
        $labelTahap = ['dikirim' => 'Sudah dikirim', 'lolos_spk' => 'Lolos SPK', 'sakti' => 'Di SAKTI', 'otp_ppk' => 'OTP PPK', 'ppspm' => 'Selesai (PPSPM)'];
        foreach ($kirimMemoOpsi as &$opsi) {
            $opsi['tahap'] = $opsi['siap'] ? \App\Services\MemoTahapService::tahapSaatIni($opsi['key']) : null;
            $opsi['bisaKirim'] = in_array($opsi['tahap'], ['draft', 'dikembalikan'], true);
        }
        unset($opsi);
        // Route memo.kirim hanya untuk role user, admin, super_admin
        $bolehKirimMemo = in_array(auth()->user()?->role, ['user', 'admin', 'super_admin'], true);

        $lamaHari = $agenda->tanggal_mulai && $agenda->tanggal_selesai
            ? $agenda->tanggal_mulai->diffInDays($agenda->tanggal_selesai) + 1
            : null;

        // Gaya bersama halaman ini: kartu putih bergaris tipis, tombol putih + ikon berwarna lembut.
        $kartu = 'rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/50';
        $tombol = 'inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm shadow-slate-200/60 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40';
        $ikon = 'h-4 w-4 shrink-0';
        $labelMeta = 'text-[11px] font-medium uppercase tracking-wider text-slate-400';
        $nilaiMeta = 'mt-1 text-sm font-medium text-slate-800';

        // Chip dokumen per peserta: sudah terisi = hijau lembut + centang, belum = putih bergaris
        $chip = 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1.5 text-xs font-medium transition-colors';
        $chipBelum = $chip . ' border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900';
        $chipSudah = $chip . ' border-emerald-200 bg-emerald-50 text-emerald-800 hover:border-emerald-300 hover:bg-emerald-100';
        $ikonCentang = '<svg class="h-3.5 w-3.5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>';
        $ikonKosong = '<svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="8.25" /></svg>';

        // Tombol grup (Nominatif / Memorandum) di kepala kartu peserta
        $tombolKecil = 'inline-flex h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-medium text-slate-700 shadow-sm shadow-slate-200/60 transition-colors hover:bg-slate-50 hover:text-slate-900';
        $tombolKecilWaspada = 'inline-flex h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-amber-300 bg-amber-50 px-3.5 text-xs font-medium text-amber-800 transition-colors hover:bg-amber-100';
    @endphp

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('warning'))
                <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                    <ul class="space-y-0.5">
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ============ Ringkasan agenda + aksi ============ --}}
            {{-- Tanpa overflow-hidden: dropdown Kirim Memorandum harus bisa keluar dari kartu --}}
            <section class="{{ $kartu }}">
                <div class="grid grid-cols-2 gap-x-6 gap-y-5 p-5 sm:p-6 lg:grid-cols-4">
                    <div class="min-w-0">
                        <p class="{{ $labelMeta }}">Tujuan</p>
                        <p class="{{ $nilaiMeta }} flex items-center gap-1.5">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                            <span class="truncate">{{ $agenda->tujuan ?: '-' }}</span>
                        </p>
                    </div>
                    <div class="min-w-0">
                        <p class="{{ $labelMeta }}">Tanggal</p>
                        <p class="{{ $nilaiMeta }} flex items-center gap-1.5">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16.5" rx="2.5" /><path stroke-linecap="round" d="M16 2.5v4M8 2.5v4M3 10h18" /></svg>
                            <span class="truncate">{{ $agenda->tanggal_mulai->translatedFormat('d M Y') }} – {{ $agenda->tanggal_selesai->translatedFormat('d M Y') }}</span>
                        </p>
                        @if ($lamaHari)
                            <p class="mt-0.5 pl-[1.375rem] text-xs text-slate-500">{{ $lamaHari }} hari</p>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="{{ $labelMeta }}">Peserta</p>
                        <p class="{{ $nilaiMeta }} flex items-center gap-1.5">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                            {{ $agenda->pegawai->count() }} orang
                        </p>
                    </div>
                    <div class="min-w-0">
                        <p class="{{ $labelMeta }}">Anggaran (MAK)</p>
                        @if ($agenda->mak)
                            <p class="{{ $nilaiMeta }} truncate font-mono text-[13px]" title="{{ $agenda->mak }}">{{ $agenda->mak }}</p>
                        @else
                            <p class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Belum dipilih
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:flex-wrap sm:items-center sm:px-6">
                    <a href="{{ route('agendas.edit', $agenda) }}" class="{{ $tombol }}">
                        <svg class="{{ $ikon }} text-amber-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                        Edit Agenda & Peserta
                    </a>
                    <a href="{{ route('agendas.peserta', $agenda) }}" class="{{ $tombol }}">
                        <svg class="{{ $ikon }} text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>
                        Edit Biaya
                    </a>
                    @if ($agenda->mak)
                        <a href="{{ route('agendas.anggaran', $agenda) }}" class="{{ $tombol }}">
                            <svg class="{{ $ikon }} text-sky-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                            Edit Anggaran & Memo
                        </a>
                    @else
                        <a href="{{ route('agendas.anggaran', $agenda) }}"
                            class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-amber-300 bg-amber-50 px-4 text-sm font-medium text-amber-800 transition-colors hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/40">
                            <svg class="{{ $ikon }} text-amber-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                            Pilih Anggaran & Memo
                        </a>
                    @endif
                    <a href="{{ route('agendas.kompilasi', $agenda) }}" target="_blank" class="{{ $tombol }}"
                        title="Gabungkan semua dokumen di halaman ini jadi satu PDF">
                        <svg class="{{ $ikon }} text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                        Kompilasi PDF
                    </a>

                    {{-- Kirim Memorandum (dropdown PNS / Non PNS) --}}
                    @if ($bolehKirimMemo && Gate::allows('buat-memo') && !$agenda->induk_jakarta_id)
                        <div class="relative sm:ml-auto" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            <button type="button" @click="open = !open"
                                class="inline-flex h-10 w-full items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-blue-700 bg-blue-700 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:border-blue-800 hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-1">
                                <svg class="{{ $ikon }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
                                Kirim Memorandum
                                <svg class="h-4 w-4 opacity-80 transition-transform" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </button>

                            <div x-show="open" x-cloak x-transition.duration.150ms
                                class="absolute left-0 z-40 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg shadow-slate-900/10 sm:left-auto sm:right-0">
                                @if (!collect($kirimMemoOpsi)->contains('ada', true))
                                    <p class="px-3 py-2.5 text-sm text-slate-500">Belum ada peserta.</p>
                                @endif
                                @foreach ($kirimMemoOpsi as $opsi)
                                    @if ($opsi['ada'] && $opsi['siap'] && !$opsi['bisaKirim'])
                                        <a href="{{ route('memo.index') }}"
                                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-slate-500 transition-colors hover:bg-slate-50">
                                            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                            <span>{{ $opsi['label'] }} <span class="text-xs text-slate-400">({{ $labelTahap[$opsi['tahap']] ?? $opsi['tahap'] }})</span></span>
                                        </a>
                                    @elseif ($opsi['ada'] && $opsi['siap'])
                                        <form method="POST" action="{{ route('memo.kirim', $opsi['key']) }}">
                                            @csrf
                                            <button type="submit"
                                                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-slate-700 transition-colors hover:bg-blue-50 hover:text-blue-800">
                                                <svg class="h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
                                                Kirim {{ $opsi['label'] }}
                                            </button>
                                        </form>
                                    @elseif ($opsi['ada'])
                                        <a href="{{ route('agendas.anggaran', $agenda) }}"
                                            class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-slate-500 transition-colors hover:bg-slate-50"
                                            title="MAK / nomor memo belum diisi">
                                            <svg class="h-4 w-4 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                                            <span>{{ $opsi['label'] }} <span class="text-xs text-slate-400">(lengkapi anggaran dulu)</span></span>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            {{-- ============ Perdin Jakarta: memo gabungan ============ --}}
            @if ($agenda->isJakarta())
                @php
                    $rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
                    $tglAgenda = fn($a) => $a->tanggal_mulai?->translatedFormat('d M Y') . ($a->tanggal_selesai && !$a->tanggal_selesai->isSameDay($a->tanggal_mulai) ? ' – ' . $a->tanggal_selesai->translatedFormat('d M Y') : '');
                    $induk = $agenda->indukJakarta;
                    $adalahInduk = !$agenda->induk_jakarta_id && $agenda->anakJakarta->isNotEmpty();
                    $terbuka = $adalahInduk ? $agenda->gabunganJakartaTerbuka() : false;
                @endphp
                <section class="{{ $kartu }} p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Perdin Jakarta</span>
                                @if ($adalahInduk)
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $terbuka ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $terbuka ? 'Memo gabungan terbuka' : 'Memo gabungan ditutup' }}
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-2 text-base font-semibold text-slate-800">
                                @if ($induk)
                                    Agenda ini ikut memo gabungan
                                @elseif ($adalahInduk)
                                    Memo gabungan ({{ $agenda->anakJakarta->count() + 1 }} agenda)
                                @else
                                    Memo gabungan Jakarta
                                @endif
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                @if ($induk)
                                    Nominatif dan memorandum ikut agenda induk. SPD tetap dicetak per agenda dari halaman ini.
                                @elseif ($adalahInduk)
                                    Nominatif dan memorandum agenda ini sudah termasuk agenda nyusul di bawah. Tutup memonya kalau sudah siap dikirim ke Keuangan / input SAKTI.
                                @else
                                    Agenda Jakarta bisa jadi induk memo (isi nomor memo di Anggaran), atau ikut memo Jakarta lain yang masih terbuka.
                                @endif
                            </p>
                        </div>

                        @if ($adalahInduk)
                            <form method="POST" action="{{ route('agendas.jakarta.kunci', $agenda) }}">
                                @csrf
                                <button type="submit" class="{{ $tombol }}"
                                    onclick="return confirm('{{ $agenda->jakarta_dikunci_at ? 'Buka lagi memo gabungan ini?' : 'Tutup memo gabungan? Agenda lain tidak bisa ikut lagi.' }}')">
                                    @if ($agenda->jakarta_dikunci_at)
                                        <svg class="{{ $ikon }} text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                        Buka Memo Gabungan
                                    @else
                                        <svg class="{{ $ikon }} text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                        Tutup Memo Gabungan
                                    @endif
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Agenda nyusul: induk + anak --}}
                    @if ($induk)
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            <div class="min-w-0">
                                <p class="{{ $labelMeta }}">Agenda induk</p>
                                <a href="{{ route('agendas.show', $induk) }}" class="mt-0.5 block truncate text-sm font-semibold text-blue-700 hover:underline">{{ $induk->uraian_kegiatan }}</a>
                                <p class="text-xs text-slate-500">{{ $tglAgenda($induk) }}
                                    @if ($induk->nomor_memo_pns) · Memo PNS {{ $induk->nomor_memo_pns }} @endif
                                    @if ($induk->nomor_memo_non_pns) · Memo Non PNS {{ $induk->nomor_memo_non_pns }} @endif
                                </p>
                            </div>
                            @if ($induk->gabunganJakartaTerbuka())
                                <form method="POST" action="{{ route('agendas.jakarta.lepas', $agenda) }}">
                                    @csrf
                                    <button type="submit" class="{{ $tombolKecilWaspada }}" onclick="return confirm('Lepas agenda ini dari memo gabungan?')">Lepas dari gabungan</button>
                                </form>
                            @endif
                        </div>
                    @elseif ($adalahInduk)
                        @php
                            $kelompok = $agenda->kelompokJakarta();
                            $totalPns = $kelompok->sum(fn($a) => $a->biayaSendiri('PNS'));
                            $totalNon = $kelompok->sum(fn($a) => $a->biayaSendiri('Non PNS'));
                        @endphp
                        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-sm">
                                <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-400">
                                    <tr>
                                        <th class="px-4 py-2.5 font-medium">Agenda</th>
                                        <th class="px-4 py-2.5 font-medium">Tanggal</th>
                                        <th class="px-4 py-2.5 font-medium text-right">Peserta</th>
                                        <th class="px-4 py-2.5 font-medium text-right">PNS</th>
                                        <th class="px-4 py-2.5 font-medium text-right">Non PNS</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($kelompok as $a)
                                        <tr>
                                            <td class="px-4 py-2.5">
                                                @if ($a->id === $agenda->id)
                                                    <span class="font-medium text-slate-800">{{ $a->uraian_kegiatan }}</span>
                                                    <span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">INDUK</span>
                                                @else
                                                    <a href="{{ route('agendas.show', $a) }}" class="font-medium text-blue-700 hover:underline">{{ $a->uraian_kegiatan }}</a>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $tglAgenda($a) }}</td>
                                            <td class="px-4 py-2.5 text-right text-slate-600">{{ $a->pegawai->count() }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-slate-700">{{ $rp($a->biayaSendiri('PNS')) }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-slate-700">{{ $rp($a->biayaSendiri('Non PNS')) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-slate-50 font-semibold text-slate-800">
                                    <tr>
                                        <td class="px-4 py-2.5" colspan="2">Total memo gabungan</td>
                                        <td class="px-4 py-2.5 text-right">{{ $kelompok->sum(fn($a) => $a->pegawai->count()) }}</td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">{{ $rp($totalPns) }}</td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">{{ $rp($totalNon) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @elseif ($indukTerbuka->isNotEmpty())
                        <form method="POST" action="{{ route('agendas.jakarta.gabung', $agenda) }}" class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end">
                            @csrf
                            <div class="min-w-0 flex-1">
                                <label class="{{ $labelMeta }} mb-1.5 block">Tambah ke memo Jakarta yang masih terbuka</label>
                                <select name="induk_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-400 focus:ring-1 focus:ring-blue-400">
                                    @foreach ($indukTerbuka as $calon)
                                        <option value="{{ $calon->id }}">{{ $tglAgenda($calon) }} — {{ \Illuminate\Support\Str::limit($calon->uraian_kegiatan, 70) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-blue-700 bg-blue-700 px-4 text-sm font-medium text-white shadow-sm hover:bg-blue-800">
                                Gabungkan
                            </button>
                        </form>
                    @elseif (!filled($agenda->nomor_memo_pns) && !filled($agenda->nomor_memo_non_pns))
                        <p class="mt-4 rounded-xl border border-dashed border-slate-200 px-4 py-3 text-sm text-slate-500">
                            Belum ada memo Jakarta yang terbuka. Isi nomor memo di
                            <a href="{{ route('agendas.anggaran', $agenda) }}" class="font-medium text-blue-700 hover:underline">Anggaran</a>
                            supaya agenda ini jadi induk dan agenda Jakarta berikutnya bisa ikut.
                        </p>
                    @endif
                </section>
            @endif

            {{-- ============ Dokumen pendukung ============ --}}
            <section class="{{ $kartu }}"
                x-data="{ openDokumen: {{ session('success') && str_contains(session('success'), 'okumen') ? 'true' : 'false' }} }">
                @php
                    $totalDokumenKategori = count($kategoriList);
                    $dokTerupload = collect($kategoriList)->keys()->filter(fn($key) => $agenda->dokumen($key))->count();
                    $dokPersen = $totalDokumenKategori > 0 ? round(($dokTerupload / $totalDokumenKategori) * 100) : 0;
                    $dokLengkap = $dokTerupload === $totalDokumenKategori;
                @endphp

                <button type="button" @click="openDokumen = !openDokumen" :aria-expanded="openDokumen"
                    class="flex w-full items-center justify-between gap-4 p-5 text-left sm:px-6">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-slate-800">Dokumen Pendukung</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Upload {{ $totalDokumenKategori }} dokumen pendukung agenda ini.</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <div class="hidden w-32 sm:block">
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $dokLengkap ? 'bg-emerald-500' : 'bg-blue-700' }} transition-all" style="width: {{ $dokPersen }}%"></div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $dokLengkap ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">
                            {{ $dokTerupload }}/{{ $totalDokumenKategori }} terupload
                        </span>
                        <span class="grid h-8 w-8 place-items-center rounded-full text-slate-400 transition-colors hover:bg-slate-100">
                            <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': openDokumen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </span>
                    </div>
                </button>

                <div x-show="openDokumen" x-cloak x-transition.duration.200ms class="border-t border-slate-100 p-5 sm:p-6">

                    {{-- Form hapus dipisah per kategori (tidak boleh ada <form> di dalam form upload).
                    Konfirmasi hapus lewat confirmDelete() (SweetAlert2). --}}
                    @foreach ($kategoriList as $key => $label)
                        @php $existing = $agenda->dokumen($key); @endphp
                        @if ($existing)
                            <form id="hapus-dok-{{ $key }}"
                                action="{{ route('agendas.dokumen.destroy', [$agenda, $existing]) }}" method="POST"
                                class="hidden">
                                @csrf @method('DELETE')
                            </form>
                        @endif
                    @endforeach

                    {{-- Satu form untuk upload semua kategori sekaligus --}}
                    <form action="{{ route('agendas.dokumen.store-all', $agenda) }}" method="POST"
                        enctype="multipart/form-data" class="space-y-5">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach ($kategoriList as $key => $label)
                                @php $existing = $agenda->dokumen($key); @endphp

                                <div class="min-w-0 rounded-xl border p-4 transition-colors {{ $existing ? 'border-slate-200 bg-white' : 'border-dashed border-slate-300 bg-slate-50/60' }}">
                                    <div class="mb-3 flex items-center justify-between gap-3">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <svg class="h-5 w-5 shrink-0 {{ $existing ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                @if ($existing)
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                @endif
                                            </svg>
                                            <span class="break-words text-sm font-semibold text-slate-800">{{ $label }}</span>
                                        </div>
                                        <span class="shrink-0 whitespace-nowrap text-xs font-medium {{ $existing ? 'text-emerald-700' : 'text-slate-400' }}">
                                            {{ $existing ? 'Sudah diupload' : 'Belum diupload' }}
                                        </span>
                                    </div>

                                    @if ($existing)
                                        <div class="mb-3 flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                                            <a href="{{ asset('storage/' . $existing->file_path) }}" target="_blank"
                                                class="flex min-w-0 items-center gap-2 text-slate-700 transition-colors hover:text-blue-700">
                                                <svg class="h-4 w-4 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" /></svg>
                                                <span class="truncate font-medium">{{ $existing->nama_file }}</span>
                                            </a>
                                            <x-tombol-aksi jenis="hapus" :hanya-ikon="true"
                                                onclick="confirmDelete('hapus-dok-{{ $key }}', 'file {{ $label }}')" />
                                        </div>
                                    @endif

                                    <input type="file" name="files[{{ $key }}]"
                                        class="w-full cursor-pointer rounded-lg border border-slate-200 bg-white text-sm text-slate-500 outline-none transition file:mr-3 file:border-0 file:border-r file:border-slate-200 file:bg-slate-50 file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-100 focus:border-blue-400 focus:ring-1 focus:ring-blue-400">
                                    <p class="mt-1.5 text-xs text-slate-400">
                                        {{ $existing ? 'Pilih file baru untuk mengganti.' : 'PDF, JPG, atau PNG.' }}
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-blue-700 bg-blue-700 px-5 text-sm font-medium text-white shadow-sm transition-colors hover:border-blue-800 hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-1 sm:w-auto">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                                Simpan Semua Dokumen
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            @php
                // Urutan sama kayak halaman Pegawai: prioritas urutan manual (drag & drop),
                // yang belum pernah diurutkan jatuh ke default (golongan tertinggi dulu, lalu nama).
                $pegawaiUrut = $agenda->pegawai->sort(function ($a, $b) {
                    $urutanA = $a->urutan ?? PHP_INT_MAX;
                    $urutanB = $b->urutan ?? PHP_INT_MAX;

                    return $urutanA <=> $urutanB
                        ?: $b->golongan_rank <=> $a->golongan_rank
                        ?: $a->nama <=> $b->nama;
                });

                $pnsPegawai = $pegawaiUrut->filter(fn($p) => ($p->status_kepegawaian ?? 'PNS') === 'PNS')->values();
                $nonPnsPegawai = $pegawaiUrut->filter(fn($p) => ($p->status_kepegawaian ?? 'PNS') === 'Non PNS')->values();

                // Agenda nyusul Jakarta: nominatif & memo dicetak dari agenda induknya (sudah termasuk agenda ini)
                $agendaMemo = $agenda->induk_jakarta_id && $agenda->indukJakarta ? $agenda->indukJakarta : $agenda;
                $groups = [
                    [
                        'key' => 'pns',
                        'label' => 'Peserta PNS',
                        'list' => $pnsPegawai,
                        'nominatif_route' => 'pns',
                        'nominatif_label' => 'Nominatif PNS',
                        'memorandum_route' => 'pns',
                        'memorandum_label' => 'Memorandum PNS',
                        'memo_siap' => !empty($agendaMemo->mak) && !empty($agendaMemo->nomor_memo_pns),
                        'dot' => \App\Support\Warna::dot('pegawai', 'pns'),
                    ],
                    [
                        'key' => 'nonpns',
                        'label' => 'Peserta Non PNS',
                        'list' => $nonPnsPegawai,
                        'nominatif_route' => 'non-pns',
                        'nominatif_label' => 'Nominatif Non PNS',
                        'memorandum_route' => 'non-pns',
                        'memorandum_label' => 'Memorandum Non PNS',
                        'memo_siap' => !empty($agendaMemo->mak) && !empty($agendaMemo->nomor_memo_non_pns),
                        // Non PNS oranye, sama dengan badge Non PNS di Memorandum
                        'dot' => \App\Support\Warna::dot('pegawai', 'non_pns'),
                    ],
                ];

                // SPD butuh nomor surat tugas dari agenda
                $spdTerisi = !empty($agenda->nomor_st);
            @endphp

            {{-- ============ Peserta per kelompok ============ --}}
            @foreach ($groups as $group)
                <section class="{{ $kartu }} overflow-hidden">

                    {{-- Kepala kartu: judul + aksi grup (Nominatif & Memorandum) --}}
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="flex items-center gap-2.5">
                            <span class="h-2 w-2 rounded-full {{ $group['dot'] }}"></span>
                            <h3 class="text-base font-semibold text-slate-800">{{ $group['label'] }}</h3>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $group['list']->count() }}</span>
                        </div>
                        @if ($group['list']->count() > 0)
                            <div class="grid grid-cols-2 gap-2 sm:flex">
                                <a href="{{ route('agendas.nominatif', [$agendaMemo, $group['nominatif_route']]) }}" target="_blank" class="{{ $tombolKecil }}">
                                    <svg class="h-4 w-4 shrink-0 text-violet-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5" /></svg>
                                    {{ $group['nominatif_label'] }}
                                </a>
                                @if ($group['memo_siap'])
                                    <a href="{{ route('agendas.memorandum.pdf', [$agendaMemo, $group['memorandum_route']]) }}" target="_blank" class="{{ $tombolKecil }}">
                                        <svg class="h-4 w-4 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        {{ $group['memorandum_label'] }}
                                    </a>
                                @else
                                    <a href="{{ route('agendas.anggaran', $agendaMemo) }}" class="{{ $tombolKecilWaspada }}" title="MAK / nomor memo belum diisi">
                                        <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                                        Lengkapi Anggaran
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($group['list']->isEmpty())
                        <p class="px-6 py-10 text-center text-sm text-slate-400">Belum ada peserta di kategori ini.</p>
                    @else
                        {{-- Kolom judul (desktop) --}}
                        <div class="hidden grid-cols-[2.5rem_minmax(0,1.1fr)_minmax(0,2fr)_auto] gap-4 bg-slate-50 px-6 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 lg:grid">
                            <span>No</span>
                            <span>Nama Pegawai</span>
                            <span>Dokumen</span>
                            <span class="text-right">Gabungan</span>
                        </div>

                        <ul class="divide-y divide-slate-100">
                            @foreach ($group['list'] as $p)
                                @php
                                    $pivot = $p->pivot;
                                    // Rincian Biaya dianggap terisi kalau salah satu komponen biayanya sudah ada nilainya
                                    $rincianBiayaTerisi = ($pivot->tiket ?? 0) > 0
                                        || ($pivot->lumpsum ?? 0) > 0
                                        || ($pivot->representatif ?? 0) > 0
                                        || ($pivot->hotel ?? 0) > 0;
                                    $pengRiilTerisi = ($pivot->peng_riil ?? 0) > 0 || !empty($pivot->peng_riil_detail);
                                    $dokPeserta = [
                                        ['SPD', route('agendas.spd', [$agenda, $p]), $spdTerisi],
                                        ['Rincian Biaya', route('agendas.rincian-biaya', [$agenda, $p]), $rincianBiayaTerisi],
                                        ['Pengeluaran Riil', route('agendas.pengeluaran-riil', [$agenda, $p]), $pengRiilTerisi],
                                    ];
                                @endphp
                                <li class="grid grid-cols-1 gap-3 px-5 py-4 transition-colors hover:bg-slate-50/60 sm:px-6 lg:grid-cols-[2.5rem_minmax(0,1.1fr)_minmax(0,2fr)_auto] lg:items-center lg:gap-4">
                                    <span class="hidden text-sm tabular-nums text-slate-400 lg:block">{{ $loop->iteration }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ $p->nama_gelar ?? $p->nama }}</p>
                                        @if (!empty($p->nip))
                                            <p class="mt-0.5 truncate text-xs tabular-nums text-slate-500">NIP {{ $p->nip }}</p>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($dokPeserta as [$namaDok, $urlDok, $terisi])
                                            <a href="{{ $urlDok }}" target="_blank" class="{{ $terisi ? $chipSudah : $chipBelum }}"
                                                title="{{ $terisi ? 'Sudah terisi' : 'Belum terisi' }}">
                                                {!! $terisi ? $ikonCentang : $ikonKosong !!}
                                                {{ $namaDok }}
                                            </a>
                                        @endforeach
                                    </div>
                                    <div class="lg:text-right">
                                        <a href="{{ route('agendas.merge-pdf', [$agenda, $p]) }}" target="_blank" class="{{ $tombolKecil }}">
                                            <svg class="h-4 w-4 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 8.25V6a2.25 2.25 0 0 0-2.25-2.25H6A2.25 2.25 0 0 0 3.75 6v8.25A2.25 2.25 0 0 0 6 16.5h2.25m8.25-8.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-7.5A2.25 2.25 0 0 1 8.25 18v-1.5m8.25-8.25h-6a2.25 2.25 0 0 0-2.25 2.25v6" /></svg>
                                            Merge Dokumen
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach

        </div>
    </div>
</x-app-layout>
