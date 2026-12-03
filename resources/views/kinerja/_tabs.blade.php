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
        'kegiatan' => [
            'label' => 'Kegiatan dan IKU',
            'ikon' => 'M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5',
        ],
    ];
@endphp

{{-- Ukuran tab disamakan dengan resources/views/disposisi/_tabs.blade.php (mode menyatu) --}}
<div class="border-b border-slate-200 bg-slate-50 p-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <nav class="flex w-full gap-1 overflow-x-auto sm:inline-flex sm:w-auto" aria-label="Tampilan kinerja">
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
            @if (request('iku') && $aktif === 'kegiatan')
                <input type="hidden" name="iku" value="{{ request('iku') }}">
            @endif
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