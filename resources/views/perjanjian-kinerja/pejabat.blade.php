<x-app-layout title="Data Pejabat">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Data Pejabat') }}</h2>
    </x-slot>

    @include('perjanjian-kinerja._gaya')

    <style>
        .pj-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .84rem; }
        .pj-table th { text-align: left; font-size: .68rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b; font-weight: 600; background: #f8fafc; padding: .65rem .9rem; border-bottom: 1px solid #e5e7eb; }
        .pj-table td { padding: .55rem .9rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #374151; }
        .pj-table tr:hover td { background: #fafcff; }
        .pj-aksi { display: flex; gap: .35rem; justify-content: flex-end; }
        .pj-add { display: grid; gap: .6rem; grid-template-columns: minmax(0, 1fr); align-items: end; }
        @media (min-width: 768px) { .pj-add { grid-template-columns: 5rem minmax(0, 1fr) minmax(0, 1.4fr) auto; } }
    </style>

    <div class="bg-gradient-to-b from-gray-50/70 to-white min-h-full">
        <div class="py-6 sm:py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-5">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('pk.index') }}" class="pk-link text-sm">← Kembali ke Perjanjian Kinerja</a>
                <form method="GET" class="flex gap-2">
                    <input type="search" name="q" value="{{ $q }}" class="pk-input" style="width: 16rem;"
                        placeholder="Cari nama / jabatan…">
                    <button class="pk-btn pk-btn-ghost pk-btn-sm">Cari</button>
                </form>
            </div>

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Tambah pejabat --}}
            <section class="pk-card">
                <div class="pk-card-head">
                    <span class="pk-step">+</span>
                    <div>
                        <h3>Tambah Pejabat</h3>
                        <p>Tulis nama <b>tanpa gelar</b>, sesuai format Perjanjian Kinerja.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('pk.pejabat.store') }}" class="pj-add">
                    @csrf
                    <label class="pk-field">
                        <span>Urutan</span>
                        <input type="number" name="urutan" value="{{ old('urutan', $urutanBerikut) }}" min="0"
                            class="pk-input">
                    </label>
                    <label class="pk-field">
                        <span>Nama</span>
                        <input type="text" name="nama" value="{{ old('nama') }}" required class="pk-input"
                            placeholder="mis. Achmad Murman">
                    </label>
                    <label class="pk-field">
                        <span>Jabatan</span>
                        <input type="text" name="jabatan" value="{{ old('jabatan') }}" required class="pk-input"
                            placeholder="mis. Kepala Biro Manajemen Kinerja, Data dan Informasi">
                    </label>
                    <button type="submit" class="pk-btn pk-btn-primary">Tambah</button>
                </form>
            </section>

            {{-- Daftar --}}
            <div class="pk-card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="pj-table">
                        <thead>
                            <tr>
                                <th style="width: 5.5rem;">Urutan</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $pj)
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
                                        <td>
                                            <div class="pj-aksi">
                                                <button type="button" class="pk-btn pk-btn-ghost pk-btn-sm"
                                                    @click="ubah = true">Ubah</button>
                                                <x-delete-button :action="route('pk.pejabat.destroy', $pj)"
                                                    :label="'pejabat ' . $pj->nama" :id="'pejabat-' . $pj->id"
                                                    class="pk-btn pk-btn-ghost pk-btn-sm" style="color:#dc2626;" />
                                            </div>
                                        </td>
                                    </template>

                                    {{-- Mode ubah (satu form per baris) --}}
                                    <template x-if="ubah">
                                        <td colspan="4">
                                            <form method="POST" action="{{ route('pk.pejabat.update', $pj) }}"
                                                class="pj-add">
                                                @csrf
                                                @method('PUT')
                                                <input type="number" name="urutan" value="{{ $pj->urutan }}" min="0"
                                                    class="pk-input" aria-label="Urutan">
                                                <input type="text" name="nama" value="{{ $pj->nama }}" required
                                                    class="pk-input" aria-label="Nama">
                                                <input type="text" name="jabatan" value="{{ $pj->jabatan }}" required
                                                    class="pk-input" aria-label="Jabatan">
                                                <div class="pj-aksi">
                                                    <button type="button" class="pk-btn pk-btn-ghost pk-btn-sm"
                                                        @click="ubah = false">Batal</button>
                                                    <button type="submit"
                                                        class="pk-btn pk-btn-primary pk-btn-sm">Simpan</button>
                                                </div>
                                            </form>
                                        </td>
                                    </template>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 2.5rem; color: #9ca3af;">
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
