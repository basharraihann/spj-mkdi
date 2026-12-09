<x-app-layout title="Memo Gabungan Jakarta">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight break-words">Memo Gabungan Jakarta</h2>
    </x-slot>

    @php
        $rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $tglAgenda = fn($a) => $a->tanggal_mulai?->translatedFormat('d M Y')
            . ($a->tanggal_selesai && !$a->tanggal_selesai->isSameDay($a->tanggal_mulai) ? ' – ' . $a->tanggal_selesai->translatedFormat('d M Y') : '');

        $kartu = 'rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/50';
        $tombol = 'inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm shadow-slate-200/60 transition-colors hover:bg-slate-50 hover:text-slate-900';
        $tombolKecil = 'inline-flex h-8 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 shadow-sm shadow-slate-200/60 transition-colors hover:bg-slate-50 hover:text-slate-900';
        $labelMeta = 'text-[11px] font-medium uppercase tracking-wider text-slate-400';
        $labelTahap = ['draft' => 'Draft', 'dikembalikan' => 'Dikembalikan', 'dikirim' => 'Dikirim ke Keuangan', 'lolos_spk' => 'Lolos SPK', 'sakti' => 'Di SAKTI', 'otp_ppk' => 'OTP PPK', 'ppspm' => 'Selesai (PPSPM)'];

        $totalPns = $kelompok->sum(fn($a) => $a->biayaSendiri('PNS'));
        $totalNon = $kelompok->sum(fn($a) => $a->biayaSendiri('Non PNS'));
        $jumlahPeserta = $kelompok->sum(fn($a) => $a->pegawai->count());
        $adaPns = $kelompok->contains(fn($a) => $a->pegawai->where('status_kepegawaian', 'PNS')->isNotEmpty());
        $adaNon = $kelompok->contains(fn($a) => $a->pegawai->where('status_kepegawaian', 'Non PNS')->isNotEmpty());
        $mulai = $kelompok->min('tanggal_mulai');
        $selesai = $kelompok->max('tanggal_selesai');
    @endphp

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('warning'))
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
            @endif

            {{-- ============ Ringkasan kumpulan ============ --}}
            <section class="{{ $kartu }} p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-indigo-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">Memo Gabungan Jakarta</span>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $terbuka ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $terbuka ? 'Terbuka, agenda lain masih bisa ikut' : 'Ditutup' }}
                            </span>
                        </div>
                        <h3 class="mt-2 text-lg font-semibold text-slate-800 break-words">{{ $induk->uraian_kegiatan }}</h3>
                        <p class="mt-0.5 text-sm text-slate-500">
                            {{ $kelompok->count() }} agenda · {{ $mulai?->translatedFormat('d M Y') }} – {{ $selesai?->translatedFormat('d M Y') }}
                            @if ($induk->mak) · MAK {{ $induk->mak }} @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('agendas.index') }}" class="{{ $tombol }}">Kembali</a>
                        @if ($kelompok->count() > 1 || $induk->anakJakarta->isNotEmpty())
                            <form method="POST" action="{{ route('agendas.jakarta.kunci', $induk) }}"
                                @if ($induk->jakarta_dikunci_at)
                                    data-konfirmasi="Buka lagi memo gabungan?" data-konfirmasi-pesan="Agenda Jakarta lain bisa ikut digabung lagi ke memo ini." data-konfirmasi-ok="Ya, buka"
                                @else
                                    data-konfirmasi="Tutup memo gabungan?" data-konfirmasi-pesan="Agenda Jakarta lain tidak bisa ikut lagi. Memo siap dikirim ke Keuangan dan diinput ke SAKTI." data-konfirmasi-ok="Ya, tutup"
                                @endif>
                                @csrf
                                <button type="submit" class="{{ $tombol }}">
                                    {{ $induk->jakarta_dikunci_at ? 'Buka Memo Gabungan' : 'Tutup Memo Gabungan' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- KPI --}}
                <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <p class="{{ $labelMeta }}">Agenda</p>
                        <p class="mt-1 text-xl font-semibold text-slate-800">{{ $kelompok->count() }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <p class="{{ $labelMeta }}">Peserta (perjalanan)</p>
                        <p class="mt-1 text-xl font-semibold text-slate-800">{{ $jumlahPeserta }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <p class="{{ $labelMeta }}">Total PNS</p>
                        <p class="mt-1 text-xl font-semibold tabular-nums text-slate-800">{{ $rp($totalPns) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <p class="{{ $labelMeta }}">Total Non PNS</p>
                        <p class="mt-1 text-xl font-semibold tabular-nums text-slate-800">{{ $rp($totalNon) }}</p>
                    </div>
                </div>

                {{-- Memo & nominatif gabungan (dicetak dari agenda induk) --}}
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    @foreach ([['PNS', 'pns', 'pns', 'nomor_memo_pns', $adaPns], ['Non PNS', 'non_pns', 'non-pns', 'nomor_memo_non_pns', $adaNon]] as [$label, $st, $slug, $kolom, $ada])
                        @continue(!$ada)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-700">Memo {{ $label }}</p>
                                @isset($tahap[$st])
                                    <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200">{{ $labelTahap[$tahap[$st]] ?? $tahap[$st] }}</span>
                                @endisset
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $induk->{$kolom} ?: 'Nomor memo belum diisi' }}</p>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                <a href="{{ route('agendas.nominatif', [$induk, $slug]) }}" target="_blank" class="{{ $tombolKecil }}">Nominatif {{ $label }}</a>
                                @if ($induk->mak && $induk->{$kolom})
                                    <a href="{{ route('agendas.memorandum.pdf', [$induk, $slug]) }}" target="_blank" class="{{ $tombolKecil }}">Memorandum {{ $label }}</a>
                                @else
                                    <a href="{{ route('agendas.anggaran', $induk) }}" class="{{ $tombolKecil }}">Lengkapi anggaran induk</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- ============ Agenda di dalam kumpulan ============ --}}
            <section class="{{ $kartu }} overflow-hidden" x-data="{ buka: null }">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h3 class="text-base font-semibold text-slate-800">Agenda dalam memo ini</h3>
                    <p class="text-xs text-slate-400">SPD tetap per agenda. Buka detail tiap agenda untuk dokumen dan peserta lengkapnya.</p>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($kelompok as $no => $a)
                        @php
                            $adalahInduk = $a->id === $induk->id;
                            $dok = $a->dokumenUploads->count();
                        @endphp
                        <div>
                            <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                                <button type="button" class="flex min-w-0 flex-1 items-start gap-3 text-left"
                                    @click="buka = buka === {{ $a->id }} ? null : {{ $a->id }}">
                                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $adalahInduk ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700' }} text-xs font-semibold">{{ $no + 1 }}</span>
                                    <span class="min-w-0">
                                        <span class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-semibold text-slate-800 break-words">{{ $a->uraian_kegiatan }}</span>
                                            <span class="rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">{{ $adalahInduk ? 'INDUK' : 'NYUSUL' }}</span>
                                        </span>
                                        <span class="mt-0.5 block text-xs text-slate-500">
                                            {{ $tglAgenda($a) }} · ST {{ $a->nomor_st ?: '-' }} · {{ $a->pegawai->count() }} peserta · dokumen {{ $dok }}/{{ $totalDokumenKategori }}
                                        </span>
                                    </span>
                                    <svg class="mt-1 h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="{ 'rotate-180': buka === {{ $a->id }} }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                </button>

                                <div class="flex shrink-0 items-center gap-4 sm:justify-end">
                                    <div class="text-right text-xs tabular-nums">
                                        <div class="text-slate-400">PNS <span class="font-semibold text-slate-700">{{ $rp($a->biayaSendiri('PNS')) }}</span></div>
                                        <div class="text-slate-400">Non PNS <span class="font-semibold text-slate-700">{{ $rp($a->biayaSendiri('Non PNS')) }}</span></div>
                                    </div>
                                    <x-tombol-aksi jenis="lihat" :href="route('agendas.show', $a)" />
                                    @if (!$adalahInduk && $terbuka)
                                        <form method="POST" action="{{ route('agendas.jakarta.lepas', $a) }}"
                                            data-konfirmasi="Lepas dari memo gabungan?" data-konfirmasi-varian="merah" data-konfirmasi-ok="Ya, lepas"
                                            data-konfirmasi-pesan="Biaya agenda “{{ $a->uraian_kegiatan }}” keluar dari memo ini. Anggaran sebelum digabung dipulihkan.">
                                            @csrf
                                            <input type="hidden" name="kembali" value="gabungan">
                                            <button type="submit" class="{{ $tombolKecil }} !border-amber-300 !bg-amber-50 !text-amber-800">Lepas</button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            {{-- Peserta + SPD per agenda --}}
                            <div x-show="buka === {{ $a->id }}" x-cloak x-transition.opacity class="bg-slate-50/60 px-5 pb-4 sm:px-6">
                                @if ($a->pegawai->isEmpty())
                                    <p class="py-3 text-sm text-slate-400">Belum ada peserta.</p>
                                @else
                                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                                        <table class="w-full text-sm">
                                            <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-400">
                                                <tr>
                                                    <th class="px-4 py-2 font-medium">Peserta</th>
                                                    <th class="px-4 py-2 font-medium">Status</th>
                                                    <th class="px-4 py-2 text-right font-medium">Biaya</th>
                                                    <th class="px-4 py-2 text-right font-medium">Dokumen</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($a->pegawai as $p)
                                                    <tr>
                                                        <td class="px-4 py-2 text-slate-700">{{ $p->nama_gelar ?? $p->nama }}</td>
                                                        <td class="px-4 py-2 text-xs text-slate-500">{{ $p->status_kepegawaian ?? 'PNS' }}</td>
                                                        <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-slate-700">{{ $rp($a->biayaPeserta($p)) }}</td>
                                                        <td class="px-4 py-2">
                                                            <div class="flex justify-end gap-1.5">
                                                                <a href="{{ route('agendas.spd', [$a, $p]) }}" target="_blank" class="{{ $tombolKecil }}">SPD</a>
                                                                <a href="{{ route('agendas.rincian-biaya', [$a, $p]) }}" target="_blank" class="{{ $tombolKecil }}">Rincian</a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3 text-sm font-semibold text-slate-800 sm:px-6">
                    <span>Total memo gabungan</span>
                    <span class="tabular-nums">{{ $rp($totalPns + $totalNon) }}</span>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
