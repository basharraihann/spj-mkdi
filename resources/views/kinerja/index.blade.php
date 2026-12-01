<x-app-layout title="Kinerja">
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Kinerja</h2>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @include('kinerja._tabs', ['aktif' => $tab, 'tahun' => $tahun, 'tahunList' => $tahunList])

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
</x-app-layout>