{{--
    Pembungkus halaman: satu kartu besar (gaya sama dengan Disposisi dan Kinerja), tanpa tab.
    Bar atas = ikon + judul (+ keterangan singkat) di kiri, tombol di kanan; isi halaman di bawahnya.

    Props
      judul       judul bar atas
      keterangan  teks kecil di bawah judul (opsional)
      ikon        path SVG heroicons (outline) untuk ikon di bar atas (opsional)
    Slot
      aksi        tombol / kontrol di kanan bar atas (opsional)
      (default)   isi halaman
--}}
@props(['judul', 'keterangan' => null, 'ikon' => null])

<div {{ $attributes->merge(['class' => 'mx-auto max-w-7xl px-3 py-4 sm:px-6 sm:py-8 lg:px-8']) }}>
    <section class="overflow-clip rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-3 py-2.5 sm:px-4">
            <div class="flex min-w-0 items-center gap-3">
                @if ($ikon)
                    <span class="grid h-8 w-8 flex-none place-items-center rounded-lg bg-blue-600 text-white shadow-sm sm:h-9 sm:w-9">
                        <svg style="width:1.15rem;height:1.15rem" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}" />
                        </svg>
                    </span>
                @endif
                <div class="min-w-0">
                    <h3 class="truncate text-sm font-semibold text-slate-900">{{ $judul }}</h3>
                    @if ($keterangan)
                        <p class="text-[11.5px] leading-snug text-slate-500 sm:text-xs">{{ $keterangan }}</p>
                    @endif
                </div>
            </div>
            @isset($aksi)
                <div class="hk-aksi flex w-full flex-wrap items-center gap-2 sm:w-auto">{{ $aksi }}</div>
            @endisset
        </div>

        <style>@media (max-width:639px){.hk-aksi>*{flex:1 1 auto;justify-content:center}}</style>
        <div class="space-y-3 p-2.5 sm:space-y-4 sm:p-4">
            {{ $slot }}
        </div>
    </section>
</div>
