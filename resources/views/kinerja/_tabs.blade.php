@php
    $daftarTab = [
        'iku' => [
            'label' => 'IKU dan Anggaran',
            'ikon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        ],
        'rapat' => [
            'label' => 'Ringkasan Rapat',
            'ikon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        ],
        'perdin' => [
            'label' => 'Rekap Perdin Pegawai',
            'ikon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        ],
    ];
@endphp

{{-- Ukuran tab disamakan dengan resources/views/disposisi/_tabs.blade.php (mode menyatu) --}}
<div class="rounded-t-2xl border-b border-slate-200 bg-slate-50 p-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <nav class="flex w-full gap-1 overflow-x-auto sm:inline-flex sm:w-auto" aria-label="Tampilan kinerja" data-tab-swap>
            @foreach ($daftarTab as $kunci => $t)
                <a href="{{ route('kinerja.index', ['tampil' => $kunci, 'tahun' => $tahun]) }}" @if ($aktif === $kunci)
                aria-current="page" @endif @class([
                        'inline-flex flex-none items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100',
                        'bg-blue-600 text-white shadow-sm' => $aktif === $kunci,
                        'text-slate-600 hover:bg-white hover:text-slate-900' => $aktif !== $kunci,
                    ])>
                    <svg class="h-4 w-4 flex-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['ikon'] }}" />
                    </svg>
                    {{ $t['label'] }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('kinerja.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tampil" value="{{ $aktif }}">
            <label for="tahun" class="text-sm font-medium text-slate-600">Tahun</label>
            <select id="tahun" name="tahun" onchange="this.form.submit()"
                class="h-9 rounded-lg border border-slate-200 bg-white py-0 pl-3 pr-8 text-sm font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
                @foreach ($tahunList as $th)
                    <option value="{{ $th }}" @selected($th == $tahun)>{{ $th }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>