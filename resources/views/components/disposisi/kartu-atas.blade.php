{{--
    Kartu atas bersama untuk tab Perlu Disposisi, Daftar, Kalender, dan Jadwal Pegawai.
    Isinya: bar tab + tombol "Input disposisi", baris pencarian, lalu "Filter lanjutan".

    Props
      tampil      perlu | daftar | kalender | jadwal   (tab yang aktif)
      q           isi kolom cari
      placeholder teks petunjuk kolom cari
      resetUrl    URL tombol Reset (null = tombol tidak muncul)
      lanjut      true bila ada filter lanjutan yang aktif (panel terbuka + titik biru)
      bolehCatat  tampilkan tombol "Input disposisi"
      salinAgenda tampilkan tombol "Salin agenda" (TU, tab Daftar). Popupnya: disposisi._salin-agenda
      action      URL form (default: disposisi.index)
      formId      id untuk <form> (opsional)
      cari        false = sembunyikan seluruh form pencarian + filter (default: true)

    Slot
      (default)   isi filter lanjutan, taruh <x-disposisi.pilih> / <x-disposisi.kolom>
      hidden      <input type="hidden"> tambahan
      tambahan    isi yang selalu tampil di bawah baris cari (di luar filter lanjutan)
      bawah       isi yang menyatu di bawah form dalam kartu yang sama (mis. daftar surat)
--}}
@props([
    'tampil',
    'q' => '',
    'placeholder' => 'Cari…',
    'resetUrl' => null,
    'lanjut' => false,
    'bolehCatat' => false,
    'salinAgenda' => false,
    'action' => null,
    'formId' => null,
    'cari' => true,
])

<section {{ $attributes->merge(['class' => 'overflow-clip rounded-2xl border border-slate-200 bg-white']) }}>

    @once
        <style>
            /* Layar kecil: tab bisa digeser tanpa scrollbar kasar, tombol Input disposisi selebar kartu */
            nav[aria-label="Tampilan disposisi"] { scrollbar-width: none; -ms-overflow-style: none; }
            nav[aria-label="Tampilan disposisi"]::-webkit-scrollbar { display: none; }
            @media (max-width: 639px) {
                nav[aria-label="Tampilan disposisi"] a[data-tab] { padding-left: .75rem; padding-right: .75rem; }
                .kartu-input { width: 100%; }
            }
        </style>
    @endonce

    {{-- Tab + tombol input --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 p-2">
        @include('disposisi.kalender._tab', ['tampil' => $tampil, 'menyatu' => true])

        @if ($salinAgenda || $bolehCatat)
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto max-sm:[&>*]:flex-1">
        @if ($salinAgenda)
            <button type="button" x-data @click="$dispatch('buka-salin-agenda')"
                class="kartu-input inline-flex h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm shadow-slate-200/60 transition-colors hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40">
                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" /></svg>
                <span>Salin agenda</span>
            </button>
        @endif
        @if ($bolehCatat)
            <a href="{{ route('disposisi.create') }}"
                class="kartu-input inline-flex h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-blue-700 bg-blue-700 px-4 text-sm font-medium text-white no-underline transition-colors hover:border-blue-800 hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-1">
                <span class="inline-flex items-center justify-center gap-1.5"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg><span>Input disposisi</span></span>
            </a>
        @endif
        </div>
        @endif
    </div>

    {{-- Pencarian + filter (disembunyikan kalau $cari = false, mis. tab Perlu Disposisi) --}}
    @if ($cari)
        <form method="GET" action="{{ $action ?: route('disposisi.index') }}" @if ($formId) id="{{ $formId }}" @endif
            class="space-y-3 p-3 sm:p-4 @isset($bawah) border-b border-slate-100 @endisset">

            <div hidden>{{ $hidden ?? '' }}</div>
            <div class="flex items-center gap-2">
                <div class="relative min-w-0 flex-1">
                    <label for="cari" class="sr-only">Cari disposisi</label>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                    </svg>
                    <input id="cari" type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="{{ $placeholder }}"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 pl-9 text-sm sm:py-2.5 text-slate-900 placeholder:text-slate-400 shadow-none outline-none transition hover:border-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100">
                </div>

                <div class="flex flex-none gap-1 sm:gap-2">
                    <button class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold sm:px-5 sm:py-2.5 text-white transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200 sm:flex-none">Cari</button>
                    @if ($resetUrl)
                        <a href="{{ $resetUrl }}"
                            class="inline-flex items-center justify-center rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 sm:px-4 sm:py-2.5 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-200">Reset</a>
                    @endif
                </div>
            </div>

            {{-- Selalu tampil (di luar filter lanjutan) --}}
            {{ $tambahan ?? '' }}

            {{-- Filter lanjutan --}}
            @if (! $slot->isEmpty())
                <details class="group" @if ($lanjut) open @endif>
                    <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
                        <svg class="h-4 w-4 transition group-open:rotate-90" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                        Filter lanjutan
                        @if ($lanjut)
                            <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        @endif
                    </summary>

                    <div class="mt-3 grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-3">
                        {{ $slot }}
                    </div>
                </details>
            @endif
        </form>
    @endif

    {{ $bawah ?? '' }}
</section>