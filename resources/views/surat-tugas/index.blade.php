<x-app-layout title="Surat Tugas">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Surat Tugas</h2>
    </x-slot>

    @php
        $inp = 'rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400';
        $btn = 'inline-flex items-center justify-center gap-1 rounded-md border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50';
        $th = 'whitespace-nowrap border-b border-gray-200 bg-slate-50 px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <div class="min-h-full">
        <div class="mx-auto max-w-7xl px-3 py-4 sm:px-6 sm:py-8 lg:px-8">
            <section class="overflow-clip rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 p-2">
                    <form method="GET" class="flex w-full items-center gap-2 sm:w-auto">
                        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nomor / kegiatan / nama peserta…"
                            class="{{ $inp }} min-w-0 flex-1 sm:w-72 sm:flex-none">
                        <button type="submit" class="{{ $btn }}">Cari</button>
                        @if ($q !== '')
                            <a href="{{ route('surat-tugas.index') }}" class="text-xs font-medium text-blue-600 hover:underline">Reset</a>
                        @endif
                    </form>
                    <a href="{{ route('surat-tugas.create') }}"
                        class="inline-flex h-9 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-blue-700 bg-blue-700 px-4 text-sm font-medium text-white no-underline transition-colors hover:border-blue-800 hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-1 sm:w-auto">
                        <span class="inline-flex items-center justify-center gap-1.5"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg><span>Buat Surat Tugas</span></span></a>
                </div>

                <div class="overflow-x-auto">
                    <table class="tabel-hp w-full border-separate border-spacing-0 text-[13px]">
                        <thead>
                            <tr>
                                <th class="{{ $th }} w-12">No</th>
                                <th class="{{ $th }}">Surat Tugas</th>
                                <th class="{{ $th }}">Kegiatan</th>
                                <th class="{{ $th }}">Peserta</th>
                                <th class="{{ $th }} text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $st)
                                <tr class="group">
                                    <td data-hp="nomor" class="border-b border-slate-100 px-4 py-3 align-top text-gray-700 group-hover:bg-blue-50/40">{{ $daftar->firstItem() + $loop->index }}</td>
                                    <td data-hp="judul" class="border-b border-slate-100 px-4 py-3 align-top group-hover:bg-blue-50/40">
                                        @if ($st->nomor === \App\Http\Controllers\SuratTugasController::NOMOR_BAWAAN)
                                            <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600" title="Nomor diisi otomatis oleh Srikandi">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>Nomor dari Srikandi
                                            </span>
                                        @else
                                            <div class="font-semibold text-gray-900">{{ $st->nomor }}</div>
                                        @endif
                                        <div class="mt-0.5 text-[11px] text-gray-400">{{ $st->tanggal_surat?->format('d/m/Y') }}@if (auth()->user()->isAdmin() && $st->unit) · {{ $st->unit->nama }}@endif</div>
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 align-top text-gray-700 group-hover:bg-blue-50/40">
                                        <div class="max-md:line-clamp-2">{{ \Illuminate\Support\Str::limit($st->kegiatan, 110) }}</div>
                                        <div class="mt-0.5 text-[11px] text-gray-400">{{ $st->rentang_label }}@if ($st->tempat) · {{ \Illuminate\Support\Str::limit($st->tempat, 50) }}@endif</div>
                                    </td>
                                    <td data-label="Peserta" class="border-b border-slate-100 px-4 py-3 align-top text-gray-700 group-hover:bg-blue-50/40">
                                        @php $jumlahPeserta = $st->peserta->count(); @endphp
                                        @if ($jumlahPeserta)
                                            <div x-data="{ semua: false }" class="min-w-[12rem]">
                                                <div class="flex items-center gap-2.5">
                                                    <div class="flex -space-x-2">
                                                        @foreach ($st->peserta->take(3) as $p)
                                                            <x-avatar :nama="$p->nama" class="h-7 w-7 text-[10px] ring-2 ring-white" />
                                                        @endforeach
                                                        @if ($jumlahPeserta > 3)
                                                            <span class="grid h-7 w-7 place-items-center rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600 ring-2 ring-white">+{{ $jumlahPeserta - 3 }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="min-w-0 text-[12px] leading-tight">
                                                        <p class="font-medium text-slate-800">{{ $jumlahPeserta }} pegawai</p>
                                                        <p class="text-[11px] text-slate-400">{{ $jumlahPeserta > 1 ? 'Nama di lampiran' : 'Tanpa lampiran' }}</p>
                                                    </div>
                                                </div>
                                                <ul class="mt-2 space-y-0.5 text-[12.5px] text-slate-700">
                                                    @foreach ($st->peserta as $p)
                                                        <li @if ($loop->index >= 2) x-show="semua" x-cloak @endif class="flex items-center gap-1.5 truncate">
                                                            <span class="h-1 w-1 shrink-0 rounded-full bg-slate-300" aria-hidden="true"></span>{{ $p->nama }}
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                @if ($jumlahPeserta > 2)
                                                    <button type="button" @click="semua = !semua"
                                                        class="mt-1 text-[11px] font-medium text-blue-600 hover:text-blue-800"
                                                        x-text="semua ? 'Sembunyikan' : 'Lihat {{ $jumlahPeserta - 2 }} lainnya'"></button>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">Belum ada peserta</span>
                                        @endif
                                    </td>
                                    <td data-hp="aksi" class="border-b border-slate-100 px-4 py-3 align-top group-hover:bg-blue-50/40">
                                        <div class="flex items-center justify-end gap-1">
                                            <x-tombol-aksi jenis="pdf" :href="route('surat-tugas.pdf', $st)" target="_blank">PDF</x-tombol-aksi>
                                            <x-tombol-aksi jenis="ubah" :href="route('surat-tugas.edit', $st)" :hanya-ikon="true" />
                                            <x-delete-button :action="route('surat-tugas.destroy', $st)" :label="'Surat Tugas ' . $st->nomor"
                                                :id="'st-' . $st->id" :hanya-ikon="true" />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-12 text-center text-sm text-gray-400">
                                        Belum ada Surat Tugas nih.
                                        <a href="{{ route('surat-tugas.create') }}" class="font-medium text-blue-600 hover:underline">Buat sekarang</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($daftar->hasPages())
                    <div class="border-t border-slate-100 p-3">{{ $daftar->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
