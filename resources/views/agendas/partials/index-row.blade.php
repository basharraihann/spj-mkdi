{{-- Satu agenda di tabel index (baris utama + baris detail).
     Variabel: $agenda, $nomor, $totalDokumenKategori, $anggotaDari (id induk gabungan Jakarta, atau null). --}}
@php
    $dokLengkap = $agenda->dokumen_uploads_count ?? 0;
    $dokTotal = $totalDokumenKategori;
    $persen = $dokTotal > 0 ? round(($dokLengkap / $dokTotal) * 100) : 0;

    $dokWarna = match (true) {
        $dokTotal == 0 => 'bg-gray-200',
        $persen >= 100 => 'bg-green-500',
        $persen >= 50 => 'bg-amber-400',
        default => 'bg-red-400',
    };

    $dokTeksWarna = match (true) {
        $dokTotal == 0 => 'text-gray-400',
        $persen >= 100 => 'text-green-600',
        $persen >= 50 => 'text-amber-600',
        default => 'text-red-500',
    };

    $legs = $agenda->daftarTujuan();
    $tujuanTeks = strtolower($legs->map(fn($l) => $l->tujuan . ' ' . $l->kota_tujuan)->implode(' '));
    $searchBlob = strtolower($agenda->uraian_kegiatan) . ' ' . $tujuanTeks;
    $bulanAgenda = $agenda->tanggal_mulai->format('n');

    $picNama = $agenda->pic->nama_gelar ?? $agenda->pic->nama ?? null;

    $pesertaPns = $agenda->pegawai->where('status_kepegawaian', 'PNS')->values();
    $pesertaNonPns = $agenda->pegawai->where('status_kepegawaian', 'Non PNS')->values();

    // Anggota memo gabungan Jakarta: baris disembunyikan sampai kumpulannya dibuka
    $anggotaDari = $anggotaDari ?? null;
    $kelasAnggota = $anggotaDari ? ' js-anggota-gabungan hidden' : ' js-agenda-top';
    // Biaya per agenda sendiri (induk gabungan tidak ikut menjumlah agenda nyusul di baris ini)
    $biayaAsnBaris = $anggotaDari ? $agenda->biayaSendiri('PNS') : $agenda->biaya_asn;
    $biayaNonAsnBaris = $anggotaDari ? $agenda->biayaSendiri('Non PNS') : $agenda->biaya_non_asn;
@endphp

{{-- BARIS UTAMA. Tidak pakai border-kiri lagi (itu sumber bug
garis birunya) — pembeda cukup dari warna latar + chevron. --}}
<tr class="js-agenda-row js-agenda-toggle {{ $anggotaDari ? 'bg-indigo-50/30' : 'bg-white' }} hover:bg-gray-50/60 transition align-top cursor-pointer{{ $kelasAnggota }}"
    data-search="{{ $searchBlob }}" data-tujuan="{{ $tujuanTeks }}"
    data-bulan="{{ $bulanAgenda }}" data-agenda-id="{{ $agenda->id }}"
    @if ($anggotaDari) data-gabungan="{{ $anggotaDari }}" @endif>
    <td class="px-2 py-3 text-center text-gray-400 tabular-nums js-agenda-number">
        <div class="{{ $anggotaDari ? '' : 'js-agenda-number-text' }}">{{ $nomor }}</div>
        {{-- Chevron kecil polos: tanda "bisa diklik", warnanya
        berubah abu -> biru & berputar 90° saat dibuka --}}
        <svg class="js-toggle-chevron h-3 w-3 mx-auto mt-1 text-gray-300 transition-all duration-200"
            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
        </svg>
    </td>
    <td class="px-3 py-3 font-semibold text-gray-800">
        @if ($anggotaDari)
            <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">
                {{ $agenda->id === $anggotaDari ? 'Induk memo' : 'Nyusul' }}
            </span>
        @elseif ($agenda->isJakarta())
            <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-600">
                Perdin Jakarta{{ $agenda->induk_jakarta_id ? ' Â· ikut memo gabungan' : '' }}
            </span>
        @endif
        <span class="line-clamp-2 break-words">{{ $agenda->uraian_kegiatan }}</span>
    </td>
    <td class="px-3 py-3 text-gray-500">
        @foreach ($legs as $leg)
            <div class="{{ $loop->first ? '' : 'mt-1.5 border-t border-dashed border-gray-200 pt-1.5' }}">
                <div class="font-medium text-gray-700 truncate">{{ $leg->tujuan }}</div>
                <div class="text-xs text-gray-400 truncate">{{ $leg->kota_tujuan ?: '—' }}</div>
            </div>
        @endforeach
        @if ($legs->count() > 1)
            <span class="mt-1 inline-block rounded-full bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-600">{{ $legs->count() }} tujuan</span>
        @endif
    </td>
    <td class="px-3 py-3 text-gray-500 text-xs leading-snug">
        @foreach ($legs as $leg)
            <div class="{{ $loop->first ? '' : 'mt-1.5 border-t border-dashed border-gray-200 pt-1.5' }}">
                {{ $leg->tanggal_mulai->translatedFormat('d M Y') }}
                <span class="text-gray-300">–</span>
                {{ $leg->tanggal_selesai->translatedFormat('d M Y') }}
            </div>
        @endforeach
    </td>
    <td data-label="Biaya ASN"
        class="px-3 py-3 text-right tabular-nums text-xs leading-snug {{ $biayaAsnBaris == 0 ? 'text-gray-300' : 'text-gray-700 font-medium' }}">
        Rp {{ number_format($biayaAsnBaris, 0, ',', '.') }}
    </td>
    <td data-label="Biaya Non-ASN"
        class="px-3 py-3 text-right tabular-nums text-xs leading-snug {{ $biayaNonAsnBaris == 0 ? 'text-gray-300' : 'text-gray-700 font-medium' }}">
        Rp {{ number_format($biayaNonAsnBaris, 0, ',', '.') }}
    </td>
    <td data-label="Dokumen" class="px-3 py-3">
        <div class="flex flex-col items-center gap-1 w-full">
            <span class="text-[11px] font-semibold {{ $dokTeksWarna }}">
                {{ $dokLengkap }}/{{ $dokTotal }}
            </span>
            <div class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full {{ $dokWarna }} rounded-full transition-all"
                    style="width: {{ $persen }}%"></div>
            </div>
        </div>
    </td>
    {{-- js-no-toggle: klik di dalam sel ini TIDAK memicu buka/tutup baris --}}
    <td class="px-2 py-3 js-no-toggle">
        <div class="flex flex-col items-center justify-center gap-1.5">
            <x-tombol-aksi jenis="lihat" :href="route('agendas.show', $agenda)" class="w-full" />
            <x-delete-button :action="route('agendas.destroy', $agenda)" :label="'agenda ini'" :id="'agenda-' . $agenda->id" class="w-full" />
        </div>
    </td>
</tr>

{{-- BARIS DETAIL: default "hidden", baru dimunculkan lewat JS.
Pembeda dari baris utama sekarang cuma latar biru muda +
label "DETAIL AGENDA" (tanpa border kiri yang tadi bug), dan
ada panah kecil statis di kolom nomor yang menunjuk turun dari
nomor baris utama ke isi detail. --}}
<tr class="js-agenda-row js-agenda-detail hidden bg-blue-50/40{{ $anggotaDari ? ' js-anggota-detail' : '' }}"
    @if ($anggotaDari) data-gabungan="{{ $anggotaDari }}" @endif
    data-search="{{ $searchBlob }}" data-tujuan="{{ $tujuanTeks }}"
    data-bulan="{{ $bulanAgenda }}" data-detail-of="{{ $agenda->id }}">
    <td class="align-top pt-3">
        <svg class="h-4 w-4 mx-auto text-blue-300" fill="none" viewBox="0 0 24 24"
            stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M4 12h11m0 0l-4-4m4 4l-4 4" />
        </svg>
    </td>
    <td colspan="7" class="px-3 py-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-400 mb-3">
            Detail Agenda
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="min-w-0">
                <p
                    class="font-semibold text-gray-400 uppercase tracking-wide text-[10px] mb-1">
                    Nomor Surat Tugas</p>
                <p class="text-gray-700 font-medium break-words">
                    {{ $agenda->nomor_st ?: '—' }}</p>
                @if ($agenda->nomor_st_karo)
                    <p class="text-gray-400 mt-0.5 break-words">Karo:
                        {{ $agenda->nomor_st_karo }}</p>
                @endif
            </div>
            <div class="min-w-0">
                <p
                    class="font-semibold text-gray-400 uppercase tracking-wide text-[10px] mb-1">
                    MAK</p>
                <p class="text-gray-700 font-medium break-all">{{ $agenda->mak ?: '—' }}</p>
            </div>
            <div class="min-w-0">
                <p
                    class="font-semibold text-gray-400 uppercase tracking-wide text-[10px] mb-1">
                    PIC</p>
                <p class="text-gray-700 font-medium break-words">{{ $picNama ?: '—' }}</p>
            </div>
            <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                <p
                    class="font-semibold text-gray-400 uppercase tracking-wide text-[10px] mb-1">
                    Peserta ({{ $agenda->pegawai->count() }})
                </p>
                @if ($agenda->pegawai->isEmpty())
                    <p class="text-gray-400">Belum ada peserta.</p>
                @else
                    <div class="flex flex-wrap gap-1">
                        @foreach ($pesertaPns as $p)
                            <span
                                class="inline-flex items-center bg-blue-100 text-blue-700 text-[10px] font-medium px-2 py-0.5 rounded-full">
                                {{ $p->nama_gelar ?? $p->nama }}
                            </span>
                        @endforeach
                        @foreach ($pesertaNonPns as $p)
                            <span
                                class="inline-flex items-center bg-amber-100 text-amber-700 text-[10px] font-medium px-2 py-0.5 rounded-full">
                                {{ $p->nama_gelar ?? $p->nama }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </td>
</tr>
