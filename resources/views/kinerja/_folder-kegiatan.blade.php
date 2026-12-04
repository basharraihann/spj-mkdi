{{--
    Folder kegiatan di dalam kartu IKU: klik untuk membuka isinya (kegiatan dari IKU itu), klik lagi untuk menutup.
    Variabel: $kegiatan (koleksi DisposisiSurat).
--}}
@php $kegiatan = $kegiatan ?? collect(); @endphp
<div x-data="{ folder: false }" class="mt-4 border-t border-slate-100 pt-3">
    <button type="button" @click="folder = !folder" :aria-expanded="folder"
        class="flex w-full items-center gap-2 rounded-lg px-1.5 py-1.5 text-left transition hover:bg-slate-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
        <svg x-show="!folder" class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/></svg>
        <svg x-show="folder" x-cloak class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776"/></svg>
        <span class="flex-1 text-sm font-medium text-slate-700">Kegiatan</span>
        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-600">{{ $kegiatan->count() }}</span>
        <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="folder ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
    </button>

    <div x-show="folder" x-cloak class="mt-2 space-y-2">
        @forelse ($kegiatan as $s)
            @include('kinerja._kegiatan-item', ['s' => $s, 'pilih' => false])
        @empty
            <p class="rounded-lg border border-dashed border-slate-200 px-3 py-3 text-center text-xs text-slate-400">Belum ada kegiatan untuk IKU ini pada tahun {{ $tahun }}.</p>
        @endforelse
    </div>
</div>
