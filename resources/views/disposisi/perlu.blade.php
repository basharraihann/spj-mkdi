{{--
Tab "Perlu Disposisi" (khusus Eselon II).
Variabel: $perlu (Collection<Disposisi> dengan surat.unit & dari.unit), $tampil = 'perlu'
    Pembungkus sama dengan tab Daftar/Kalender/Jadwal: <x-disposisi.kartu-atas> (butuh prop `cari`).
        --}}
        <x-app-layout title="Disposisi">
            <x-slot name="header">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Disposisi</h2>
            </x-slot>

            @php

                $hariIni = today()->toDateString();

                $baris = $perlu->map(function ($d) {
                    $s = $d->surat;
                    $kegiatan = $s->tanggal_kegiatan ? \Illuminate\Support\Carbon::parse($s->tanggal_kegiatan) : null;
                    // Tanggal yang ditampilkan sama seperti tab Daftar: tanggal kegiatan, kalau tidak ada tanggal terima
                    $tgl = $kegiatan ?? \Illuminate\Support\Carbon::parse($s->tanggal_terima);
                    $segera = $kegiatan && $kegiatan->between(today(), today()->addDays(3)->endOfDay());

                    $sifat = \App\Models\DisposisiSurat::SIFAT[$s->sifat] ?? null;
                    if (is_array($sifat)) {
                        $sifat = $sifat['label'] ?? $sifat['nama'] ?? $s->sifat;
                    }

                    return [
                        'd' => $d,
                        's' => $s,
                        'kegiatan' => $kegiatan,
                        'tgl' => $tgl,
                        'segera' => $segera,
                        'baru' => $d->status === 'baru',
                        'hari' => (int) $d->created_at->copy()->startOfDay()->diffInDays(today()),
                        'sifat' => $sifat,
                    ];
                });
            @endphp

            <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">

                <x-disposisi.kartu-atas tampil="perlu" :cari="false"
                    :boleh-catat="\App\Models\DisposisiSurat::bolehKelola(auth()->user())">

                    <x-slot name="bawah">
                        <div class="grid gap-3 p-3 sm:p-4">
                            @forelse ($baris as $b)
                                                @php
                                                    $d = $b['d'];
                                                    $s = $b['s'];
                                                    $kegiatan = $b['kegiatan'];
                                                    $hariIniKartu = $b['tgl']->toDateString() === $hariIni;
                                                @endphp

                                                <a href="{{ route('disposisi.show', $s->id) }}"
                                                    class="group grid items-center gap-4 rounded-xl border border-slate-200 bg-white p-4 transition hover:border-blue-300 hover:shadow-sm focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100 sm:grid-cols-[5.5rem_minmax(0,1fr)_auto]">

                                                    {{-- Tanggal (sama dengan tab Daftar) --}}
                                                    <div
                                                        class="flex items-center gap-3 sm:flex-col sm:items-center sm:gap-0 sm:border-r sm:border-slate-200 sm:pr-4 sm:text-center">
                                                        <p @class([
                                                            'text-sm font-medium',
                                                            'text-orange-500' => $hariIniKartu,
                                                            'text-slate-500' => !$hariIniKartu,
                                                        ])>{{ $b['tgl']->translatedFormat('D') }}</p>
                                                        <p @class([
                                                            'text-3xl font-bold leading-tight',
                                                            'text-orange-500' => $hariIniKartu,
                                                            'text-slate-800' => !$hariIniKartu,
                                                        ])>{{ $b['tgl']->format('d') }}</p>
                                                        <p class="text-xs text-slate-500">{{ $b['tgl']->translatedFormat('M Y') }}</p>
                                                    </div>

                                                    {{-- Isi --}}
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            @if ($b['baru'])
                                                                <span
                                                                    class="rounded-full bg-blue-600 px-2 py-0.5 text-[11px] font-semibold text-white">Baru</span>
                                                            @endif
                                                            @if ($b['sifat'])
                                                                <span
                                                                    class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $b['sifat'] }}</span>
                                                            @endif
                                                            <span class="truncate text-xs text-slate-400">{{ $s->nomor_surat }}</span>
                                                            @if ($b['segera'])
                                                                <span
                                                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                                                    Kegiatan
                                                                    {{ $kegiatan->isToday() ? 'hari ini' : ($kegiatan->isTomorrow() ? 'besok' : $kegiatan->diffForHumans()) }}
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <p
                                                            class="mt-1.5 line-clamp-2 text-base font-semibold leading-snug text-slate-900 group-hover:text-blue-700">
                                                            {{ $s->perihal }}
                                                        </p>

                                                        <div
                                                            class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                                                            @if ($kegiatan && $s->waktu_mulai)
                                                                <span class="inline-flex items-center gap-1.5">
                                                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24"
                                                                        stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                                            d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                    </svg>
                                                                    {{ substr($s->waktu_mulai, 0, 5) }}@if ($s->waktu_selesai) -
                                                                    {{ substr($s->waktu_selesai, 0, 5) }}@endif
                                                                </span>
                                                            @endif
                                                            <span class="inline-flex min-w-0 items-center gap-1.5">
                                                                <svg class="h-3.5 w-3.5 flex-none text-slate-400" fill="none"
                                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                                                    aria-hidden="true">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m14 0h2M5 21H3M9 7h1m-1 4h1m4-4h1m-1 4h1" />
                                                                </svg>
                                                                <span class="truncate">{{ $s->asal_surat }}</span>
                                                            </span>
                                                            @if ($s->tempat)
                                                                <span class="inline-flex min-w-0 items-center gap-1.5">
                                                                    <svg class="h-3.5 w-3.5 flex-none text-slate-400" fill="none"
                                                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                                                        aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                                            d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                                    </svg>
                                                                    <span class="truncate">{{ $s->tempat }}</span>
                                                                </span>
                                                            @endif
                                                        </div>

                                                        @if ($d->dari)
                                                            <div class="mt-2 flex items-center gap-2">
                                                                <x-avatar :user="$d->dari" class="h-6 w-6 text-[10px]"
                                                                    style="height:1.5rem;width:1.5rem;font-size:.625rem" />
                                                                <span class="truncate text-xs text-slate-600">Dicatat oleh
                                                                    {{ $d->dari->name }}</span>
                                                            </div>
                                                        @endif
                                                    </div>

                                                    {{-- Lama menunggu + aksi --}}
                                                    <div
                                                        class="flex items-center justify-between gap-4 sm:flex-col sm:items-end sm:justify-center sm:gap-2">
                                                        <p @class([
                                                            'inline-flex items-center gap-1.5 text-xs font-medium',
                                                            'text-red-600' => $b['hari'] >= 3,
                                                            'text-amber-600' => $b['hari'] >= 1 && $b['hari'] < 3,
                                                            'text-slate-500' => $b['hari'] < 1,
                                                        ])>
                                   <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                                stroke-width="2" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                            {{ $b['hari'] < 1 ? 'Masuk hari ini' : 'Menunggu ' . $b['hari'] . ' hari' }}
                                                        </p>

                                                        <span
                                                            class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition group-hover:bg-blue-700">
                                                            Disposisikan
                                                        </span>
                                                    </div>
                                                </a>
                            @empty
                                <div class="flex flex-col items-center px-6 py-14 text-center">
                                    <span
                                        class="flex h-14 w-14 items-center justify-center rounded-full bg-green-50 text-green-600">
                                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <p class="mt-4 text-base font-semibold text-slate-900">Semua surat sudah didisposisikan
                                    </p>
                                    <p class="mt-1 max-w-sm text-sm text-slate-500">Surat baru dari TU akan muncul di sini
                                        dan
                                        jumlahnya tampil di badge tab.</p>
                                </div>
                            @endforelse
                        </div>
                    </x-slot>
                </x-disposisi.kartu-atas>
            </div>
        </x-app-layout>