<x-app-layout title="Perjanjian Kinerja">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Perjanjian Kinerja') }}</h2>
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
        .pk-empty { text-align: center; padding: 3rem 1rem; color: #9ca3af; font-size: .85rem; }
        .pk-modal-bg { position: fixed; inset: 0; background: rgba(15, 23, 42, .45); z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .pk-modal { background: #fff; border-radius: 1rem; width: 100%; max-width: 26rem; padding: 1.25rem; box-shadow: 0 20px 50px rgba(0, 0, 0, .2); }
        .pk-modal h3 { font-weight: 600; color: #111827; }
        .pk-modal p { font-size: .78rem; color: #6b7280; margin: .25rem 0 1rem; }
    </style>

    <div class="bg-gradient-to-b from-gray-50/70 to-white min-h-full" x-data="{ pw: null, lihat: false }">
        <div class="py-6 sm:py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-5">

            @if ($errors->has('password'))
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first('password') }}
                </div>
            @endif

            {{-- Bar atas: filter + tombol --}}
            <div class="pk-card" style="padding: .9rem 1rem;">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <form method="GET" class="pk-filter">
                        <input type="search" name="q" value="{{ $q }}" class="pk-input" style="min-width: 15rem;"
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

                    <div class="flex flex-wrap gap-2">
                        @if ($bolehKelolaPejabat)
                            <a href="{{ route('pk.pejabat.index') }}" class="pk-btn pk-btn-ghost">
                                Data Pejabat <span class="pk-badge">{{ $jumlahPejabat }}</span>
                            </a>
                        @endif
                        <a href="{{ route('pk.create') }}" class="pk-btn pk-btn-primary">+ Buat Perjanjian Kinerja</a>
                    </div>
                </div>
            </div>

            {{-- Daftar --}}
            <div class="pk-card" style="padding: 0; overflow: hidden;">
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
                                            <button type="button" class="pk-btn pk-btn-ghost pk-btn-sm"
                                                @click="pw = { url: @js(route('pk.pdf-password', $pk)), judul: @js('PK ' . $pk->tahun . ' · ' . $pk->judul_jabatan) }">
                                                🔒 PDF
                                            </button>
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
            </div>

            @if ($daftar->hasPages())
                <div>{{ $daftar->links() }}</div>
            @endif
        </div>

        {{-- Modal PDF berpassword --}}
        <div class="pk-modal-bg" x-show="pw" x-cloak x-transition.opacity @keydown.escape.window="pw = null"
            @click.self="pw = null">
            <form method="POST" :action="pw?.url" class="pk-modal" @submit="setTimeout(() => pw = null, 300)">
                @csrf
                <h3>Unduh PDF dengan password</h3>
                <p x-text="pw?.judul"></p>
                <label class="pk-field">
                    <span>Password untuk membuka PDF</span>
                    <div style="position: relative;">
                        <input :type="lihat ? 'text' : 'password'" name="password" required minlength="4" maxlength="50"
                            class="pk-input" autocomplete="new-password" x-ref="pwInput"
                            x-effect="if (pw) $nextTick(() => $refs.pwInput.focus())">
                        <button type="button" class="pk-link text-xs" @click="lihat = !lihat"
                            style="position: absolute; right: .7rem; top: .6rem;" x-text="lihat ? 'Sembunyikan' : 'Lihat'"></button>
                    </div>
                    <small>Minimal 4 karakter. Password tidak disimpan di sistem, catat sebelum dibagikan.</small>
                </label>
                <div class="pk-actions" style="margin-top: 1rem;">
                    <button type="button" class="pk-btn pk-btn-ghost" @click="pw = null">Batal</button>
                    <button type="submit" class="pk-btn pk-btn-primary">Unduh PDF</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
