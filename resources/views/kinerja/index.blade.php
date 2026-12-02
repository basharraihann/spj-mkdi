<x-app-layout title="Kinerja">
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Kinerja</h2>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Satu kartu besar: bar tab di atas, isi di bawah (sama seperti halaman Disposisi) --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @include('kinerja._tabs', ['aktif' => $tab, 'tahun' => $tahun, 'tahunList' => $tahunList])

            <div class="space-y-5 p-5">
                @switch($tab)
                    @case('rapat')
                        @include('kinerja._rapat')
                        @break
                    @case('kegiatan')
                        @include('kinerja._kegiatan')
                        @break
                    @default
                        @include('kinerja._iku-anggaran')
                @endswitch
            </div>
        </div>
    </div>
</x-app-layout>