<x-app-layout title="Surat Tugas">
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Surat Tugas</h2>
    </x-slot>

    @include('perjanjian-kinerja._gaya')

    <style>
        .st-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .82rem; }
        .st-table th { text-align: left; font-size: .68rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b; font-weight: 600; background: #f8fafc; padding: .7rem .9rem; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .st-table td { padding: .8rem .9rem; border-bottom: 1px solid #f1f5f9; vertical-align: top; color: #374151; }
        .st-table tr:hover td { background: #fafcff; }
        .st-table .judul { font-weight: 600; color: #111827; }
        .st-table .sub { font-size: .72rem; color: #9ca3af; margin-top: .15rem; }
        .st-badge { display: inline-block; padding: .15rem .55rem; border-radius: 999px; background: #eff6ff; color: #1d4ed8; font-weight: 700; font-size: .75rem; }
        .st-aksi { display: flex; flex-wrap: wrap; gap: .35rem; justify-content: flex-end; }
        .st-filter { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .st-filter .pk-input { width: auto; min-width: 16rem; }
        @media (max-width: 639px) {
            .st-filter .pk-input { min-width: 0; flex: 1 1 100%; }
            .st-tambah { width: 100%; justify-content: center; }
        }
    </style>

    <div class="pk-halaman">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <section class="overflow-clip rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 p-2">
                    <form method="GET" class="st-filter w-full sm:w-auto">
                        <input type="search" name="q" value="{{ $q }}" class="pk-input" placeholder="Cari nomor / kegiatan / nama peserta…">
                        <button type="submit" class="pk-btn pk-btn-ghost pk-btn-sm">Cari</button>
                        @if ($q !== '')
                            <a href="{{ route('surat-tugas.index') }}" class="pk-link text-xs">Reset</a>
                        @endif
                    </form>
                    <a href="{{ route('surat-tugas.create') }}" class="pk-btn pk-btn-primary st-tambah">+ Buat Surat Tugas</a>
                </div>

                <div style="overflow-x:auto;">
                    <table class="st-table">
                        <thead>
                            <tr>
                                <th style="width:3rem;">No</th>
                                <th>Surat Tugas</th>
                                <th>Kegiatan</th>
                                <th style="text-align:center;">Peserta</th>
                                <th style="text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $st)
                                <tr>
                                    <td>{{ $daftar->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="judul">{{ $st->nomor }}</div>
                                        <div class="sub">{{ $st->tanggal_surat?->format('d/m/Y') }}@if (auth()->user()->isAdmin() && $st->unit) · {{ $st->unit->nama }}@endif</div>
                                    </td>
                                    <td>
                                        <div>{{ \Illuminate\Support\Str::limit($st->kegiatan, 110) }}</div>
                                        <div class="sub">{{ $st->rentang_label }}@if ($st->tempat) · {{ \Illuminate\Support\Str::limit($st->tempat, 50) }}@endif</div>
                                    </td>
                                    <td style="text-align:center;" title="{{ $st->peserta->pluck('nama')->implode(', ') }}">
                                        <span class="st-badge">{{ $st->peserta->count() }}</span>
                                    </td>
                                    <td>
                                        <div class="st-aksi">
                                            <a href="{{ route('surat-tugas.edit', $st) }}" class="pk-btn pk-btn-ghost pk-btn-sm">Ubah</a>
                                            <a href="{{ route('surat-tugas.pdf', $st) }}" target="_blank" class="pk-btn pk-btn-ghost pk-btn-sm">PDF</a>
                                            <x-delete-button :action="route('surat-tugas.destroy', $st)" :label="'Surat Tugas ' . $st->nomor"
                                                :id="'st-' . $st->id" class="pk-btn pk-btn-ghost pk-btn-sm" style="color:#dc2626;" />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="pk-empty" style="text-align:center;padding:3rem 1rem;color:#9ca3af;font-size:.85rem;">
                                        Belum ada Surat Tugas.
                                        <a href="{{ route('surat-tugas.create') }}" class="pk-link">Buat sekarang</a>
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
