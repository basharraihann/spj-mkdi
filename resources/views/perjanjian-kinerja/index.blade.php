<x-app-layout title="Perjanjian Kinerja">
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Perjanjian Kinerja</h2>
    </x-slot>

    @php
        $bolehKelolaPejabat = in_array(auth()->user()?->role, ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], true);
    @endphp


<div class="min-h-full bg-[var(--ui-bg,#f9fafb)]">        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

            {{-- Satu wrapper besar: bar filter + tombol di atas, daftar menyatu di bawah (gaya sama dengan Disposisi / Kinerja) --}}
            <section class="overflow-clip rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 p-2">
                    <form method="GET" class="flex flex-wrap items-center gap-2 [&_input]:w-auto [&_select]:w-auto max-sm:[&_select]:flex-1 w-full sm:w-auto">
                        <input type="search" name="q" value="{{ $q }}" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400 min-w-[15rem] max-sm:w-full max-sm:min-w-0 max-sm:flex-[1_1_100%]"
                            placeholder="Cari jabatan / nama pejabat…">
                        <select name="tahun" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400" onchange="this.form.submit()">
                            <option value="">Semua tahun</option>
                            @foreach ($daftarTahun as $th)
                                <option value="{{ $th }}" @selected((string) $tahun === (string) $th)>{{ $th }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs">Cari</button>
                        @if ($q !== '' || $tahun)
                            <a href="{{ route('pk.index') }}" class="cursor-pointer font-medium text-blue-600 hover:underline text-xs">Reset</a>
                        @endif
                    </form>

                    <div class="max-sm:[&>a]:flex-[1_1_100%] max-sm:[&>a]:justify-center flex w-full flex-wrap gap-2 sm:w-auto">
                        @if ($bolehKelolaPejabat)
                            <a href="{{ route('pk.pejabat.index') }}" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50">
                                Data Pejabat <span class="inline-block rounded-full bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700">{{ $jumlahPejabat }}</span>
                            </a>
                        @endif
                        <a href="{{ route('pk.create') }}" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-transparent bg-blue-600 text-white shadow-sm hover:bg-blue-700">+ Buat Perjanjian Kinerja</a>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="w-full border-separate border-spacing-0 text-[13px] [&_.judul]:font-semibold [&_.judul]:text-gray-900 [&_.sub]:mt-0.5 [&_.sub]:text-[11px] [&_.sub]:text-gray-400 [&_td]:border-b [&_td]:border-slate-100 [&_td]:px-3.5 [&_td]:py-3 [&_td]:align-top [&_td]:text-gray-700 [&_th]:whitespace-nowrap [&_th]:border-b [&_th]:border-gray-200 [&_th]:bg-slate-50 [&_th]:px-3.5 [&_th]:py-3 [&_th]:text-left [&_th]:text-[11px] [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500 [&_tr:hover_td]:bg-[#fafcff]">
                        <thead>
                            <tr>
                                <th style="width: 3rem;">No</th>
                                <th>Perjanjian Kinerja</th>
                                <th>Pihak Pertama</th>
                                <th>Pihak Kedua</th>
                                <th style="text-align: center;">Indikator</th>
                                <th style="text-align: right;">Anggaran</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $pk)
                                <tr>
                                    <td>{{ $daftar->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="judul">PK {{ $pk->tahun }} · {{ $pk->judul_jabatan }}</div>
                                        <div class="sub">
                                            Diperbarui {{ $pk->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                            @if (auth()->user()->isAdmin() && $pk->unit)
                                                · {{ $pk->unit->nama ?? '' }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div>{{ $pk->pihak1_nama }}</div>
                                        <div class="sub">{{ $pk->pihak1_jabatan }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $pk->pihak2_nama }}</div>
                                        <div class="sub">{{ $pk->pihak2_jabatan }}</div>
                                    </td>
                                    <td style="text-align: center;"><span class="inline-block rounded-full bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700">{{ $pk->jumlahIndikator() }}</span>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        {{ $pk->totalAnggaran() ? \App\Models\PerjanjianKinerja::rupiah($pk->totalAnggaran()) : '—' }}
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <a href="{{ route('pk.edit', $pk) }}" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs">Ubah</a>
                                            <a href="{{ route('pk.pdf', $pk) }}" target="_blank"
                                                class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs">PDF</a>
                                            <form method="POST" action="{{ route('pk.duplikat', $pk) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs">Duplikat</button>
                                            </form>
                                            <x-delete-button :action="route('pk.destroy', $pk)"
                                                :label="'PK ' . $pk->tahun . ' ' . $pk->judul_jabatan" :id="'pk-' . $pk->id"
                                                class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs" style="color:#dc2626;" />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-12 text-center text-sm text-gray-400">
                                        Belum ada Perjanjian Kinerja.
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
    </div>
</x-app-layout>
