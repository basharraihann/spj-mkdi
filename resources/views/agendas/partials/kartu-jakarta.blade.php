{{--
    Kartu Perdin Jakarta (memo gabungan). Dipakai di agendas.show dan agendas.anggaran.
    Variabel: $agenda, $indukTerbuka (collection calon induk), $kembali ('show' | 'anggaran').
--}}
@php
    $kembali = $kembali ?? 'show';
    $kartu = $kartu ?? 'rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/50';
    $tombol = $tombol ?? 'inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm shadow-slate-200/60 transition-colors hover:bg-slate-50 hover:text-slate-900';
    $ikon = $ikon ?? 'h-4 w-4 shrink-0';
    $labelMeta = $labelMeta ?? 'text-[11px] font-medium uppercase tracking-wider text-slate-400';
    $tombolKecilWaspada = $tombolKecilWaspada ?? 'inline-flex h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-amber-300 bg-amber-50 px-3.5 text-xs font-medium text-amber-800 transition-colors hover:bg-amber-100';
    $indukTerbuka = $indukTerbuka ?? collect();
@endphp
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
                <div class="flex flex-wrap gap-2">
                <a href="{{ route('agendas.jakarta.gabungan', $agenda) }}" class="{{ $tombol }}">
                    <svg class="{{ $ikon }} text-indigo-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" /></svg>
                    Lihat Gabungan
                </a>
                <form method="POST" action="{{ route('agendas.jakarta.kunci', $agenda) }}"
                    @if ($agenda->jakarta_dikunci_at)
                        data-konfirmasi="Buka lagi memo gabungan?" data-konfirmasi-pesan="Agenda Jakarta lain bisa ikut digabung lagi ke memo ini." data-konfirmasi-ok="Ya, buka"
                    @else
                        data-konfirmasi="Tutup memo gabungan?" data-konfirmasi-pesan="Agenda Jakarta lain tidak bisa ikut lagi. Memo siap dikirim ke Keuangan dan diinput ke SAKTI." data-konfirmasi-ok="Ya, tutup"
                    @endif>
                    @csrf
                    <button type="submit" class="{{ $tombol }}">
                        @if ($agenda->jakarta_dikunci_at)
                            <svg class="{{ $ikon }} text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                            Buka Memo Gabungan
                        @else
                            <svg class="{{ $ikon }} text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                            Tutup Memo Gabungan
                        @endif
                    </button>
                </form>
                </div>
            @endif
        </div>

        {{-- Agenda nyusul: induk + anak --}}
        @if ($induk)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                <div class="min-w-0">
                    <p class="{{ $labelMeta }}">Agenda induk</p>
                    <a href="{{ route('agendas.show', $induk) }}" class="mt-0.5 block truncate text-sm font-semibold text-blue-700 hover:underline">{{ $induk->uraian_kegiatan }}</a>
                    <a href="{{ route('agendas.jakarta.gabungan', $induk) }}" class="text-xs font-medium text-indigo-700 hover:underline">Lihat semua agenda di gabungan ini &rarr;</a>
                    <p class="text-xs text-slate-500">{{ $tglAgenda($induk) }}
                        @if ($induk->nomor_memo_pns) · Memo PNS {{ $induk->nomor_memo_pns }} @endif
                        @if ($induk->nomor_memo_non_pns) · Memo Non PNS {{ $induk->nomor_memo_non_pns }} @endif
                    </p>
                </div>
                @if ($induk->gabunganJakartaTerbuka())
                    <form method="POST" action="{{ route('agendas.jakarta.lepas', $agenda) }}"
                        data-konfirmasi="Lepas dari memo gabungan?" data-konfirmasi-varian="merah" data-konfirmasi-ok="Ya, lepas"
                        data-konfirmasi-pesan="Biaya agenda ini keluar dari memo {{ $induk->uraian_kegiatan }}. Anggaran sebelum digabung dipulihkan, dan agenda ini perlu nomor memo sendiri.">
                        @csrf
                        <input type="hidden" name="kembali" value="{{ $kembali }}">
                        <button type="submit" class="{{ $tombolKecilWaspada }}">Lepas dari gabungan</button>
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
            @php
                $memoKurang = collect(['PNS' => 'nomor_memo_pns', 'Non PNS' => 'nomor_memo_non_pns'])
                    ->filter(fn($kolom, $label) => !filled($agenda->{$kolom})
                        && $kelompok->contains(fn($a) => $a->pegawai->where('status_kepegawaian', $label)->isNotEmpty()))
                    ->keys();
            @endphp
            @if ($memoKurang->isNotEmpty())
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <span>Ada peserta {{ $memoKurang->implode(' & ') }} dari agenda nyusul, tapi Nomor Memo {{ $memoKurang->implode(' & ') }} di agenda induk ini belum diisi.</span>
                    @if ($kembali !== 'anggaran')
                        <a href="{{ route('agendas.anggaran', $agenda) }}" class="font-semibold underline">Isi di Anggaran</a>
                    @endif
                </div>
            @endif
        @elseif ($indukTerbuka->isNotEmpty())
            <form method="POST" action="{{ route('agendas.jakarta.gabung', $agenda) }}" class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end"
                data-konfirmasi="Gabungkan ke memo Jakarta ini?" data-konfirmasi-ok="Ya, gabungkan"
                data-konfirmasi-pesan="Nominatif, memorandum, MAK, dan nomor memo agenda ini ikut agenda induk. SPD tetap per agenda.">
                @csrf
                <input type="hidden" name="kembali" value="{{ $kembali }}">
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
                Belum ada memo Jakarta yang terbuka.
                @if ($kembali === 'anggaran')
                    Isi nomor memo di form bawah supaya agenda ini jadi induk dan agenda Jakarta berikutnya bisa ikut.
                @else
                    Isi nomor memo di <a href="{{ route('agendas.anggaran', $agenda) }}" class="font-medium text-blue-700 hover:underline">Anggaran</a>
                    supaya agenda ini jadi induk dan agenda Jakarta berikutnya bisa ikut.
                @endif
            </p>
        @endif
    </section>
@endif
