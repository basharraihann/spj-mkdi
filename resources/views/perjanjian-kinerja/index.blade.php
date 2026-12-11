<x-app-layout title="Perjanjian Kinerja">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Perjanjian Kinerja</h2>
    </x-slot>

    @php
        $bolehKelolaPejabat = in_array(auth()->user()?->role, ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], true);
    @endphp


<div class="min-h-full" x-data="{ log: null, judulLog: '' }" @keydown.escape.window="log = null">
        <div class="mx-auto max-w-7xl px-3 py-4 sm:px-6 sm:py-8 lg:px-8">

            {{-- Satu wrapper besar: bar filter + tombol di atas, daftar menyatu di bawah (gaya sama dengan Disposisi / Kinerja) --}}
            <section class="overflow-clip rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 p-2">
                    <form method="GET" class="flex flex-wrap items-center gap-2 [&_input]:w-auto [&_select]:w-auto max-sm:[&_select]:flex-1 w-full sm:w-auto">
                        <input type="search" name="q" value="{{ $q }}" class="w-64 max-w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400 min-w-[15rem] max-sm:w-full max-sm:min-w-0 max-sm:flex-[1_1_100%]"
                            placeholder="Cari jabatan / nama pejabat…">
                        <select name="tahun" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400" onchange="this.form.submit()">
                            <option value="">Semua tahun</option>
                            @foreach ($daftarTahun as $th)
                                <option value="{{ $th }}" @selected((string) $tahun === (string) $th)>{{ $th }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-md border px-4 text-sm font-medium no-underline transition-colors border-slate-300 bg-white text-slate-700 hover:bg-slate-50 !h-8 !px-3 !text-xs">Cari</button>
                        @if ($q !== '' || $tahun)
                            <a href="{{ route('pk.index') }}" class="cursor-pointer font-medium text-blue-600 hover:underline text-xs">Reset</a>
                        @endif
                    </form>

                    <div class="max-sm:[&>*]:flex-1 max-sm:[&>*]:justify-center flex w-full flex-wrap gap-2 sm:w-auto">
                        <x-tombol-aksi jenis="log" ukuran="md" x-on:click="judulLog = 'Aktivitas terakhir'; log = {{ \Illuminate\Support\Js::from($logTerbaru) }}">Log aktivitas</x-tombol-aksi>
                        @if ($bolehKelolaPejabat)
                            <a href="{{ route('pk.pejabat.index') }}" class="inline-flex h-9 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-md border px-4 text-sm font-medium no-underline transition-colors border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                                Data Pejabat <span class="inline-block rounded-full bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700">{{ $jumlahPejabat }}</span>
                            </a>
                        @endif
                        <a href="{{ route('pk.create') }}" class="max-sm:!basis-full inline-flex h-9 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-blue-700 bg-blue-700 px-4 text-sm font-medium text-white no-underline transition-colors hover:border-blue-800 hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-1 sm:w-auto"><span class="inline-flex items-center justify-center gap-1.5"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg><span>Buat Perjanjian Kinerja</span></span></a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="tabel-hp w-full border-separate border-spacing-0 text-[13px] [&_.judul]:font-semibold [&_.judul]:text-gray-900 [&_.sub]:mt-0.5 [&_.sub]:text-[11px] [&_.sub]:text-gray-400 [&_td]:border-b [&_td]:border-slate-100 [&_td]:px-3.5 [&_td]:py-3 [&_td]:align-top [&_td]:text-gray-700 [&_th]:whitespace-nowrap [&_th]:border-b [&_th]:border-gray-200 [&_th]:bg-slate-50 [&_th]:px-3.5 [&_th]:py-3 [&_th]:text-left [&_th]:text-[11px] [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500 [&_tr:hover_td]:bg-[#fafcff]">
                        <thead>
                            <tr>
                                <th class="w-12">No</th>
                                <th>Perjanjian Kinerja</th>
                                <th>Pihak Pertama</th>
                                <th>Pihak Kedua</th>
                                <th class="!text-center">Indikator</th>
                                <th class="!text-right">Anggaran</th>
                                <th class="!text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $pk)
                                <tr>
                                    <td data-hp="nomor">{{ $daftar->firstItem() + $loop->index }}</td>
                                    <td data-hp="judul">
                                        <div class="judul">PK {{ $pk->tahun }} · {{ $pk->judul_jabatan }}</div>
                                        <div class="sub">
                                            Diperbarui {{ $pk->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                            @if (auth()->user()->isAdmin() && $pk->unit)
                                                · {{ $pk->unit->nama ?? '' }}
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Pihak I">
                                        <div>
                                            <div>{{ $pk->pihak1_nama }}</div>
                                            <div class="sub">{{ $pk->pihak1_jabatan }}</div>
                                        </div>
                                    </td>
                                    <td data-label="Pihak II">
                                        <div>
                                            <div>{{ $pk->pihak2_nama }}</div>
                                            <div class="sub">{{ $pk->pihak2_jabatan }}</div>
                                        </div>
                                    </td>
                                    <td data-label="Indikator" class="text-center"><span class="inline-block rounded-full bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700">{{ $pk->jumlahIndikator() }}</span>
                                    </td>
                                    <td data-label="Anggaran" class="whitespace-nowrap text-right">
                                        {{ $pk->totalAnggaran() ? \App\Models\PerjanjianKinerja::rupiah($pk->totalAnggaran()) : '—' }}
                                    </td>
                                    <td data-hp="aksi">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <x-tombol-aksi jenis="ubah" :href="route('pk.edit', $pk)" />
                                            <x-tombol-aksi jenis="pdf" :href="route('pk.pdf', $pk)" target="_blank" />
                                            <x-tombol-aksi jenis="log"
                                                x-on:click="judulLog = {{ \Illuminate\Support\Js::from('PK ' . $pk->tahun . ' · ' . $pk->judul_jabatan) }}; log = {{ \Illuminate\Support\Js::from($logPerPk->get($pk->id, collect())) }}" />
                                            <x-delete-button :action="route('pk.destroy', $pk)"
                                                :label="'PK ' . $pk->tahun . ' ' . $pk->judul_jabatan" :id="'pk-' . $pk->id" />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-12 text-center text-sm text-gray-400">
                                        Belum ada Perjanjian Kinerja nih.
                                        <a href="{{ route('pk.create') }}" class="cursor-pointer font-medium text-blue-600 hover:underline">Buat sekarang</a>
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

        {{-- Popup log: siapa membuat / mengubah / menghapus, kapan, dan bagian apa yang berubah --}}
        <div x-show="log !== null" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/40 p-0 sm:items-center sm:p-4" @click.self="log = null" role="dialog" aria-modal="true" aria-labelledby="judul-log">
            <div class="flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div class="min-w-0">
                        <h3 id="judul-log" class="text-base font-semibold text-slate-900">Log Perjanjian Kinerja</h3>
                        <p class="mt-0.5 truncate text-xs text-slate-500" x-text="judulLog"></p>
                    </div>
                    <x-tombol-aksi jenis="batal" :hanya-ikon="true" x-on:click="log = null">Tutup</x-tombol-aksi>
                </div>

                <div class="overflow-y-auto px-5 py-4">
                    <template x-if="log && log.length === 0">
                        <p class="py-8 text-center text-sm text-slate-400">Belum ada catatan. Log mulai terisi setelah PK dibuat atau diubah.</p>
                    </template>
                    <ol class="relative space-y-4 border-l border-slate-200 pl-5">
                        <template x-for="(l, i) in (log || [])" :key="i">
                            <li class="relative">
                                <span class="absolute -left-[26px] top-1 h-2.5 w-2.5 rounded-full ring-4 ring-white"
                                    :class="{ 'bg-emerald-500': l.aksi === 'dibuat', 'bg-blue-500': l.aksi === 'diubah', 'bg-red-500': l.aksi === 'dihapus' }"></span>
                                <p class="text-sm text-slate-800">
                                    <span class="font-semibold" x-text="l.oleh"></span>
                                    <span class="text-slate-500" x-text="l.aksi_label.toLowerCase()"></span>
                                    <span x-show="judulLog === 'Aktivitas terakhir'" class="font-medium" x-text="l.judul"></span>
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400" x-text="l.waktu"></p>
                                <div x-show="l.perubahan.length" class="mt-1.5 flex flex-wrap gap-1">
                                    <template x-for="b in l.perubahan" :key="b">
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600" x-text="b"></span>
                                    </template>
                                </div>
                            </li>
                        </template>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
