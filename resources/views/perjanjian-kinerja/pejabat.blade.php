<x-app-layout title="Data Pejabat">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Data Pejabat') }}</h2>
    </x-slot>

    @php
        // Unit untuk kolom "Unit": satu query. Induknya ditampilkan kecil di bawah nama unit.
        $unitInfo = \App\Models\Unit::get(['id', 'kode', 'parent_id'])->keyBy('id');
    @endphp


    <div class="bg-gradient-to-b from-gray-50/70 to-white min-h-full">
        <div class="py-6 sm:py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-5">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('pk.index') }}" class="cursor-pointer font-medium text-blue-600 hover:underline text-sm">← Kembali ke Perjanjian Kinerja</a>
                <form method="GET" class="flex gap-2">
                    <input type="search" name="q" value="{{ $q }}" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400" style="width: 16rem;"
                        placeholder="Cari nama / jabatan…">
                    <button class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs">Cari</button>
                </form>
            </div>

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Tambah pejabat --}}
            <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-start gap-3 [&_h3]:text-[15px] [&_h3]:font-semibold [&_h3]:leading-tight [&_h3]:text-gray-800 [&_p]:mt-0.5 [&_p]:text-xs [&_p]:text-gray-400">
                    <span class="inline-flex h-7 w-7 flex-none items-center justify-center rounded-lg bg-blue-50 text-xs font-bold text-blue-700">+</span>
                    <div>
                        <h3>Tambah Pejabat</h3>
                        <p>Tulis nama <b>tanpa gelar</b>, sesuai format Perjanjian Kinerja.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('pk.pejabat.store') }}" class="grid grid-cols-1 items-end gap-2.5 md:grid-cols-[5rem_minmax(0,1fr)_minmax(0,1.4fr)_auto]">
                    @csrf
                    <label class="block min-w-0 [&>small]:mt-1 [&>small]:block [&>small]:text-[11px] [&>small]:text-gray-400 [&>span]:mb-1 [&>span]:block [&>span]:text-xs [&>span]:font-semibold [&>span]:text-gray-600">
                        <span>Urutan</span>
                        <input type="number" name="urutan" value="{{ old('urutan', $urutanBerikut) }}" min="0"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400">
                    </label>
                    <label class="block min-w-0 [&>small]:mt-1 [&>small]:block [&>small]:text-[11px] [&>small]:text-gray-400 [&>span]:mb-1 [&>span]:block [&>span]:text-xs [&>span]:font-semibold [&>span]:text-gray-600">
                        <span>Nama</span>
                        <input type="text" name="nama" value="{{ old('nama') }}" required class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400"
                            placeholder="mis. Achmad Murman">
                    </label>
                    <label class="block min-w-0 [&>small]:mt-1 [&>small]:block [&>small]:text-[11px] [&>small]:text-gray-400 [&>span]:mb-1 [&>span]:block [&>span]:text-xs [&>span]:font-semibold [&>span]:text-gray-600">
                        <span>Jabatan</span>
                        <input type="text" name="jabatan" value="{{ old('jabatan') }}" required class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400"
                            placeholder="mis. Kepala Biro Manajemen Kinerja, Data dan Informasi">
                    </label>
                    <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-transparent bg-blue-600 text-white shadow-sm hover:bg-blue-700">Tambah</button>
                </form>
            </section>

            {{-- Daftar --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="w-full border-separate border-spacing-0 text-[13px] [&_td]:border-b [&_td]:border-slate-100 [&_td]:px-3.5 [&_td]:py-2 [&_td]:align-middle [&_td]:text-gray-700 [&_th]:border-b [&_th]:border-gray-200 [&_th]:bg-slate-50 [&_th]:px-3.5 [&_th]:py-2.5 [&_th]:text-left [&_th]:text-[11px] [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500 [&_tr:hover_td]:bg-[#fafcff]">
                        <thead>
                            <tr>
                                <th style="width: 5.5rem;">Urutan</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th>Unit</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $pj)
                                @php
                                    $unit = $pj->unit_id ? ($unitInfo[$pj->unit_id] ?? null) : null;
                                    $induk = $unit?->parent_id ? ($unitInfo[$unit->parent_id] ?? null) : null;
                                @endphp
                                <tr x-data="{ ubah: false }">
                                    <template x-if="!ubah">
                                        <td>{{ $pj->urutan }}</td>
                                    </template>
                                    <template x-if="!ubah">
                                        <td style="font-weight: 600; color: #111827;">{{ $pj->nama }}</td>
                                    </template>
                                    <template x-if="!ubah">
                                        <td>{{ $pj->jabatan }}</td>
                                    </template>
                                    <template x-if="!ubah">
                                        <td class="whitespace-nowrap [&_b]:font-semibold [&_b]:text-blue-900 [&_small]:block [&_small]:text-[11px] [&_small]:text-slate-400">
                                            @if ($unit)
                                                <b>{{ $unit->kode }}</b>
                                                @if ($induk)
                                                    <small>di bawah {{ $induk->kode }}</small>
                                                @endif
                                            @else
                                                <span class="text-slate-300" title="Belum dihubungkan ke unit">–</span>
                                            @endif
                                        </td>
                                    </template>
                                    <template x-if="!ubah">
                                        <td>
                                            <div class="flex justify-end gap-1.5">
                                                <button type="button" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs"
                                                    @click="ubah = true">Ubah</button>
                                                <x-delete-button :action="route('pk.pejabat.destroy', $pj)"
                                                    :label="'pejabat ' . $pj->nama" :id="'pejabat-' . $pj->id"
                                                    class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs" style="color:#dc2626;" />
                                            </div>
                                        </td>
                                    </template>

                                    {{-- Mode ubah (satu form per baris). Unit tidak diubah dari sini. --}}
                                    <template x-if="ubah">
                                        <td colspan="5">
                                            <form method="POST" action="{{ route('pk.pejabat.update', $pj) }}"
                                                class="grid grid-cols-1 items-end gap-2.5 md:grid-cols-[5rem_minmax(0,1fr)_minmax(0,1.4fr)_auto]">
                                                @csrf
                                                @method('PUT')
                                                <input type="number" name="urutan" value="{{ $pj->urutan }}" min="0"
                                                    class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400" aria-label="Urutan">
                                                <input type="text" name="nama" value="{{ $pj->nama }}" required
                                                    class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400" aria-label="Nama">
                                                <input type="text" name="jabatan" value="{{ $pj->jabatan }}" required
                                                    class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400" aria-label="Jabatan">
                                                <div class="flex justify-end gap-1.5">
                                                    <button type="button" class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-gray-200 bg-white text-gray-700 hover:bg-gray-50 !rounded-lg !px-3 !py-1.5 !text-xs"
                                                        @click="ubah = false">Batal</button>
                                                    <button type="submit"
                                                        class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl border px-4 py-2.5 text-[13px] font-semibold no-underline transition border-transparent bg-blue-600 text-white shadow-sm hover:bg-blue-700 !rounded-lg !px-3 !py-1.5 !text-xs">Simpan</button>
                                                </div>
                                            </form>
                                        </td>
                                    </template>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 2.5rem; color: #9ca3af;">
                                        {{ $q !== '' ? 'Tidak ada pejabat yang cocok.' : 'Belum ada data pejabat.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="text-xs text-gray-400">
                Mengubah atau menghapus data pejabat tidak mengubah PK yang sudah dibuat (nama &amp; jabatan di PK
                tersimpan sebagai salinan).
            </p>
        </div>
    </div>
</x-app-layout>