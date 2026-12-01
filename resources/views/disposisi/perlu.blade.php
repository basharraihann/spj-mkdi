{{--
Tab "Perlu Disposisi" (khusus Eselon II).
Variabel: $perlu (Collection<Disposisi> dengan surat.unit & dari.unit), $tampil = 'perlu'
--}}
@php
    use Illuminate\Support\Carbon;

    // Siapkan data tiap baris sekali
    $baris = $perlu->map(function ($d) {
        $s = $d->surat;
        $kegiatan = $s->tanggal_kegiatan ? Carbon::parse($s->tanggal_kegiatan) : null;
        $segera = $kegiatan && $kegiatan->between(today(), today()->addDays(3)->endOfDay());
        $hari = (int) $d->created_at->copy()->startOfDay()->diffInDays(today());

        $sifat = \App\Models\DisposisiSurat::SIFAT[$s->sifat] ?? null;
        if (is_array($sifat)) {
            $sifat = $sifat['label'] ?? $sifat['nama'] ?? $s->sifat;
        }

        return [
            'd' => $d,
            's' => $s,
            'kegiatan' => $kegiatan,
            'segera' => $segera,
            'baru' => $d->status === 'baru',
            'hari' => $hari,
            'sifat' => $sifat,
        ];
    });
@endphp

<x-app-layout title="Disposisi">
    {{-- Salin isi <x-slot name="header"> dari disposisi/jadwal.blade.php (baris 2-28) kalau mau header-nya identik --}}
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-slate-900">Disposisi</h1>
    </x-slot>

    <div class="mx-auto max-w-[96rem] px-4 py-6 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Bar tab --}}
            <div class="border-b border-slate-200 bg-slate-50/60 p-3">
                @include('disposisi.kalender._tab', ['tampil' => 'perlu', 'menyatu' => true])
            </div>

            {{-- Daftar kartu --}}
            <div class="space-y-3 p-4 sm:p-6">
                @forelse ($baris as $b)
                    @php
                        $d = $b['d'];
                        $s = $b['s'];
                        $kegiatan = $b['kegiatan'];
                    @endphp

                    <a href="{{ route('disposisi.show', $s->id) }}"
                        class="group relative flex flex-col gap-4 overflow-hidden rounded-xl border border-slate-200 bg-white p-4 pl-5 transition hover:border-blue-300 hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100 sm:flex-row sm:items-center">

                        {{-- Aksen kiri: amber = kegiatan segera, biru = baru, abu = lainnya --}}
                        <span @class([
                            'absolute inset-y-0 left-0 w-1',
                            'bg-amber-400' => $b['segera'],
                            'bg-blue-500' => !$b['segera'] && $b['baru'],
                            'bg-slate-200' => !$b['segera'] && !$b['baru'],
                        ]) aria-hidden="true"></span>

                        {{-- Isi --}}
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($b['baru'])
                                    <span class="rounded-full bg-blue-600 px-2 py-0.5 text-[11px] font-semibold text-white">Baru</span>
                                @endif
                                @if ($b['sifat'])
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $b['sifat'] }}</span>
                                @endif
                                @if ($b['segera'])
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                        Kegiatan {{ $kegiatan->isToday() ? 'hari ini' : ($kegiatan->isTomorrow() ? 'besok' : $kegiatan->diffForHumans()) }}
                                    </span>
                                @endif
                            </div>

                            <p class="mt-1.5 line-clamp-2 text-[15px] font-semibold leading-snug text-slate-900 group-hover:text-blue-700">
                                {{ $s->perihal }}
                            </p>

                            <p class="mt-1 truncate text-xs text-slate-500">
                                <span class="font-medium text-slate-600">{{ $s->nomor_surat }}</span>
                                · dari {{ $s->asal_surat }}
                            </p>

                            @if ($kegiatan || $s->tempat)
                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                                    @if ($kegiatan)
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            {{ $kegiatan->translatedFormat('D, d M Y') }}
                                            @if ($s->waktu_mulai)
                                                · {{ substr($s->waktu_mulai, 0, 5) }}@if ($s->waktu_selesai)–{{ substr($s->waktu_selesai, 0, 5) }}@endif
                                            @endif
                                        </span>
                                    @endif
                                    @if ($s->tempat)
                                        <span class="inline-flex min-w-0 items-center gap-1.5">
                                            <svg class="h-3.5 w-3.5 flex-none text-slate-400" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span class="truncate">{{ $s->tempat }}</span>
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Pengirim + lama menunggu + tombol --}}
                        <div class="flex flex-none items-center justify-between gap-4 sm:justify-end">
                            <div class="flex items-center gap-2.5">
                                @if ($d->dari)
                                    <x-avatar :user="$d->dari" class="h-9 w-9 text-xs" />
                                @endif
                                <div class="min-w-0 text-xs">
                                    <p class="max-w-[10rem] truncate font-medium text-slate-700">{{ $d->dari?->name ?? 'TU' }}</p>
                                    <p @class([
                                        'font-medium',
                                        'text-red-600' => $b['hari'] >= 3,
                                        'text-amber-600' => $b['hari'] >= 1 && $b['hari'] < 3,
                                        'text-slate-500' => $b['hari'] < 1,
                                    ])>
                                        {{ $b['hari'] < 1 ? 'Masuk hari ini' : 'Menunggu ' . $b['hari'] . ' hari' }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center gap-1 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition group-hover:bg-blue-700">
                                Disposisikan
                                <svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="flex flex-col items-center px-6 py-16 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-green-50 text-green-600">
                            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <p class="mt-4 text-base font-semibold text-slate-900">Semua surat sudah didisposisikan</p>
                        <p class="mt-1 max-w-sm text-sm text-slate-500">Surat baru dari TU akan muncul di sini dan
                            jumlahnya tampil di badge tab.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>