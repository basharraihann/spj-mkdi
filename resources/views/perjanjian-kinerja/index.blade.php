<x-app-layout title="Perjanjian Kinerja">
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Perjanjian Kinerja</h2>
    </x-slot>

    @include('perjanjian-kinerja._gaya')

    @php
        $bolehKelolaPejabat = in_array(auth()->user()?->role, ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], true);
    @endphp

    <style>
        .pk-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .82rem; }
        .pk-table th { text-align: left; font-size: .68rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b; font-weight: 600; background: #f8fafc; padding: .7rem .9rem; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .pk-table td { padding: .8rem .9rem; border-bottom: 1px solid #f1f5f9; vertical-align: top; color: #374151; }
        .pk-table tr:hover td { background: #fafcff; }
        .pk-table .judul { font-weight: 600; color: #111827; }
        .pk-table .sub { font-size: .72rem; color: #9ca3af; margin-top: .15rem; }
        .pk-badge { display: inline-block; padding: .15rem .55rem; border-radius: 999px; background: #eff6ff; color: #1d4ed8; font-weight: 700; font-size: .75rem; }
        .pk-aksi { display: flex; flex-wrap: wrap; gap: .35rem; justify-content: flex-end; }
        .pk-filter { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .pk-filter .pk-input { width: auto; }
        .pk-filter .pk-cari { min-width: 15rem; }
        @media (max-width: 639px) {
            .pk-filter .pk-cari { min-width: 0; width: 100%; flex: 1 1 100%; }
            .pk-filter select.pk-input { flex: 1 1 0; }
            .pk-aksi-atas > a { flex: 1 1 100%; justify-content: center; }
        }
        .pk-empty { text-align: center; padding: 3rem 1rem; color: #9ca3af; font-size: .85rem; }
    </style>

<div class="pk-halaman">        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

            {{-- Satu wrapper besar: bar filter + tombol di atas, daftar menyatu di bawah (gaya sama dengan Disposisi / Kinerja) --}}
            <section class="overflow-clip rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 p-2">
                    <form method="GET" class="pk-filter w-full sm:w-auto">
                        <input type="search" name="q" value="{{ $q }}" class="pk-input pk-cari"
                            placeholder="Cari jabatan / nama pejabat…">
                        <select name="tahun" class="pk-input" onchange="this.form.submit()">
                            <option value="">Semua tahun</option>
                            @foreach ($daftarTahun as $th)
                                <option value="{{ $th }}" @selected((string) $tahun === (string) $th)>{{ $th }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="pk-btn pk-btn-ghost pk-btn-sm">Cari</button>
                        @if ($q !== '' || $tahun)
                            <a href="{{ route('pk.index') }}" class="pk-link text-xs">Reset</a>
                        @endif
                    </form>

                    <div class="pk-aksi-atas flex w-full flex-wrap gap-2 sm:w-auto">
                        @if ($bolehKelolaPejabat)
                            <a href="{{ route('pk.pejabat.index') }}" class="pk-btn pk-btn-ghost">
                                Data Pejabat <span class="pk-badge">{{ $jumlahPejabat }}</span>
                            </a>
                        @endif
                        <a href="{{ route('pk.create') }}" class="pk-btn pk-btn-primary">+ Buat Perjanjian Kinerja</a>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="pk-table">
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
                                    <td style="text-align: center;"><span class="pk-badge">{{ $pk->jumlahIndikator() }}</span>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        {{ $pk->totalAnggaran() ? \App\Models\PerjanjianKinerja::rupiah($pk->totalAnggaran()) : '—' }}
                                    </td>
                                    <td>
                                        <div class="pk-aksi">
                                            <a href="{{ route('pk.edit', $pk) }}" class="pk-btn pk-btn-ghost pk-btn-sm">Ubah</a>
                                            <a href="{{ route('pk.pdf', $pk) }}" target="_blank"
                                                class="pk-btn pk-btn-ghost pk-btn-sm">PDF</a>
                                            <form method="POST" action="{{ route('pk.duplikat', $pk) }}">
                                                @csrf
                                                <button type="submit" class="pk-btn pk-btn-ghost pk-btn-sm">Duplikat</button>
                                            </form>
                                            <x-delete-button :action="route('pk.destroy', $pk)"
                                                :label="'PK ' . $pk->tahun . ' ' . $pk->judul_jabatan" :id="'pk-' . $pk->id"
                                                class="pk-btn pk-btn-ghost pk-btn-sm" style="color:#dc2626;" />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="pk-empty">
                                        Belum ada Perjanjian Kinerja.
                                        <a href="{{ route('pk.create') }}" class="pk-link">Buat sekarang</a>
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
