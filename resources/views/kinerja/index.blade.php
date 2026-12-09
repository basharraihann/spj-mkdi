<x-app-layout title="Kinerja">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Kinerja</h2>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Tanpa overflow-hidden: daftar dropdown (searchable) yang terbuka ke atas tidak boleh terpotong kartu --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            @include('kinerja._tabs', ['aktif' => $tab, 'tahun' => $tahun, 'tahunList' => $tahunList])

            <div class="space-y-4 p-4">
                @switch($tab)
                    @case('rapat')
                        @include('kinerja._rapat')
                        @break
                    @case('perdin')
                        @include('kinerja._perdin')
                        @break
                    @default
                        @include('kinerja._iku-anggaran')
                @endswitch
            </div>
        </div>
    </div>
</x-app-layout>