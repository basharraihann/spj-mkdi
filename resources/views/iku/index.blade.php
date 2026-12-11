<x-app-layout title="Master IKU">
    @php
        // ---------- Data unit & pengelompokan (mengikuti hierarki tabel units) ----------
        $units = $units ?? \App\Models\Unit::orderBy('urutan')->get();
        $unitMap = $units->keyBy('id');

        $grupKey = function ($u) {
            if (!$u) {
                return 'x';
            }
            return match ($u->jenis) {
                'deputi' => 'D' . $u->id,
                'sesdep', 'asdep' => 'D' . $u->parent_id,
                'sekretariat', 'biro' => 'S',
                default => 'P',
            };
        };
        $grupNama = function ($key) use ($unitMap) {
            return match (true) {
                $key === 'P' => 'Pimpinan, Staf Ahli, dan Inspektorat',
                $key === 'S' => 'Sekretariat dan Biro',
                $key === 'x' => 'Tanpa unit',
                default => $unitMap[(int) substr($key, 1)]->nama ?? 'Deputi',
            };
        };

        // ---------- Filter: unit ("123" atau kelompok "g:D6") dan pencarian teks ----------
        $filter = request('unit');
        $q = trim((string) request('q', ''));
        $adaFilter = $q !== '' || $filter;
        $cocokQ = fn($teks) => $q === '' || \Illuminate\Support\Str::contains(mb_strtolower((string) $teks), mb_strtolower($q));

        $tampil = $sasaran->filter(function ($s) use ($filter, $unitMap, $grupKey, $q, $cocokQ) {
            if ($filter) {
                $lolos = str_starts_with($filter, 'g:')
                    ? $grupKey($unitMap[$s->unit_id] ?? null) === substr($filter, 2)
                    : (string) $s->unit_id === (string) $filter;
                if (!$lolos) {
                    return false;
                }
            }
            if ($q === '') {
                return true;
            }
            return $cocokQ($s->kode . ' ' . $s->nama)
                || $s->iku->contains(fn($i) => $cocokQ($i->nomor . ' ' . $i->nama . ' ' . $i->target));
        });

        $perUnit = $tampil->groupBy(fn($s) => $s->unit_id ?? 0)
            ->sortBy(fn($rows, $uid) => $unitMap[$uid]->urutan ?? 9999);
        $perGrup = $perUnit->groupBy(fn($rows, $uid) => $grupKey($unitMap[$uid] ?? null), preserveKeys: true);
        $bukaAwal = $perUnit->count() === 1 || $q !== '';

        $opsiGrup = [];
        foreach ($units as $u) {
            $opsiGrup[$grupKey($u)][] = $u;
        }

        $totIku = $tampil->sum(fn($s) => $s->iku->count());

        // ---------- Gaya (selaras dengan halaman Perjanjian Kinerja) ----------
        $field = 'block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100';
        $lb = 'mb-1.5 block text-xs font-semibold text-slate-600';
        $btnPrimary = 'inline-flex items-center justify-center gap-2 rounded-md bg-blue-700 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40';
        $btnOutline = 'inline-flex items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40';
        $btnSm = 'inline-flex items-center justify-center rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50';
        $thead = 'text-[11px] font-semibold uppercase tracking-wider text-slate-400';
        $kolom = 'sm:grid sm:grid-cols-[2.25rem_minmax(0,1fr)_8rem_3.5rem_4rem] sm:items-start sm:gap-4';
    @endphp

    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Master IKU</h2>
    </x-slot>

    <x-halaman-kartu judul="Master IKU" keterangan="Sasaran dan indikator kinerja utama per unit"
        ikon="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5M9 11.25v1.5M12 9v3.75m3-6v6"
        x-data="{ tambahSasaran: {{ $errors->any() && old('_form_sasaran') === 'atas' ? 'true' : 'false' }} }">

        {{-- Notifikasi --}}
        @if (session('success'))
            <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.58 7.7 9.3a1 1 0 10-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc space-y-0.5 pl-5">
                    @foreach ($errors->unique() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Toolbar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="iku-bar flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('iku.index') }}" class="iku-bar-form flex min-w-0 flex-1 flex-wrap items-center gap-3">
                    <div class="iku-cari relative min-w-[14rem] flex-1 sm:max-w-sm">
                        <label for="q" class="sr-only">Cari sasaran atau indikator</label>
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.45 4.39l3.58 3.58a1 1 0 01-1.42 1.42l-3.58-3.58A7 7 0 012 9z" clip-rule="evenodd"/></svg>
                        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Cari sasaran / indikator…" class="{{ $field }} pl-10">
                    </div>

                    <label for="tahun" class="sr-only">Tahun</label>
                    <select id="tahun" name="tahun" onchange="this.form.submit()" class="{{ $field }} !w-auto">
                        @foreach ($tahunList as $t)
                            <option value="{{ $t }}" @selected($t == $tahun)>Tahun {{ $t }}</option>
                        @endforeach
                    </select>

                    <label for="unit" class="sr-only">Unit</label>
                    <select id="unit" name="unit" onchange="this.form.submit()" class="{{ $field }} !w-auto max-w-[17rem]">
                        <option value="">Semua unit</option>
                        @foreach ($opsiGrup as $key => $list)
                            <optgroup label="{{ $grupNama($key) }}">
                                <option value="g:{{ $key }}" @selected($filter === 'g:' . $key)>Seluruh kelompok ini</option>
                                @foreach ($list as $u)
                                    <option value="{{ $u->id }}" @selected((string) $filter === (string) $u->id)>{{ $u->kode }} · {{ \Illuminate\Support\Str::limit($u->nama, 46) }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>

                    <div class="iku-aksi flex items-center gap-3">
                        <button class="{{ $btnOutline }}">Cari</button>
                        @if ($adaFilter)
                            <a href="{{ route('iku.index', ['tahun' => $tahun]) }}" class="text-sm font-medium text-slate-500 hover:text-slate-800">Reset</a>
                        @endif
                    </div>
                </form>

                <button type="button" @click="tambahSasaran = !tambahSasaran" :aria-expanded="tambahSasaran" class="iku-tambah {{ $btnPrimary }}">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 4a1 1 0 011 1v4h4a1 1 0 110 2h-4v4a1 1 0 11-2 0v-4H5a1 1 0 110-2h4V5a1 1 0 011-1z"/></svg>
                    Tambah Sasaran
                </button>
            </div>

            {{-- Form tambah sasaran: bentuk tabel seperti mode "Ubah tabel", sasaran + IKU diisi sekaligus --}}
            <div x-show="tambahSasaran" x-cloak x-transition.opacity class="mt-5 rounded-2xl border border-blue-100 bg-blue-50/40 p-4 sm:p-5">
                <p class="mb-3 text-sm font-semibold text-slate-900">Sasaran baru · Tahun {{ $tahun }}</p>
                <div class="mb-3 max-w-xl">
                    <label class="{{ $lb }}" for="sk-unit">Unit kerja</label>
                    <select id="sk-unit" form="form-sasaran-atas" name="unit_id" required class="{{ $field }}">
                        <option value="">Pilih unit…</option>
                        @foreach ($opsiGrup as $key => $list)
                            <optgroup label="{{ $grupNama($key) }}">
                                @foreach ($list as $u)
                                    <option value="{{ $u->id }}" @selected((old('_form_sasaran') === 'atas' ? old('unit_id') : (is_numeric($filter) ? $filter : null)) == $u->id)>{{ $u->kode }} · {{ $u->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="iku-doc-wrap">
                    <table class="iku-doc">
                        <thead>
                            <tr>
                                <th colspan="2">Sasaran Program</th>
                                <th colspan="2">Indikator Kinerja</th>
                                <th class="iku-doc-target">Target Tahunan</th>
                                <th class="!w-36">Aksi</th>
                            </tr>
                        </thead>
                        @include('iku._form-sasaran-baru', [
                            'formKey' => 'atas', 'unitTetap' => null, 'kodeMulai' => 1,
                            'mulaiSatu' => true, 'batal' => 'tambahSasaran = false',
                        ])
                    </table>
                </div>
                <p class="mt-2 text-xs text-slate-500">Klik <b class="font-semibold">Tambah IKU</b> untuk indikator berikutnya di sasaran yang sama, atau <b class="font-semibold">Tambah sasaran</b> untuk sasaran lain di unit yang sama.</p>
            </div>
        </div>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-2 divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm sm:grid-cols-5 sm:divide-x">
            @foreach ([
                    ['Unit', $perUnit->count(), false],
                    ['IKU', $totIku, false],
                    ['Surat bertag IKU', $ringkas['iku'], false],
                    ['Non-IKU', $ringkas['non'], false],
                    ['Belum ditentukan', $ringkas['belum'], $ringkas['belum'] > 0],
                ] as [$label, $angka, $peringatan])
                    <div class="px-5 py-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-bold {{ $peringatan ? 'text-amber-600' : 'text-slate-900' }}">{{ $angka }}</p>
                    </div>
            @endforeach
        </div>

        {{-- Keadaan kosong --}}
        @if ($sasaran->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center shadow-sm">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zm0 6a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1v-2zm1 5a1 1 0 100 2h12a1 1 0 100-2H4z"/></svg>
                </div>
                <p class="mt-4 text-sm font-medium text-slate-800">Belum ada sasaran kegiatan untuk tahun {{ $tahun }}.</p>
                <p class="mt-1 text-sm text-slate-500">Salin dari tahun lalu atau tambah sasaran baru, mana yang lebih cepat.</p>
                <form method="POST" action="{{ route('iku.salin') }}" class="mt-5">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button class="{{ $btnPrimary }}">Salin dari tahun {{ $tahun - 1 }}</button>
                </form>
            </div>
        @elseif ($tampil->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center shadow-sm">
                <p class="text-sm font-medium text-slate-800">Nggak ada hasil untuk pencarian atau unit yang kamu pilih.</p>
                <a href="{{ route('iku.index', ['tahun' => $tahun]) }}" class="mt-2 inline-block text-sm font-medium text-blue-700 hover:underline">Tampilkan semua</a>
            </div>
        @endif

        @if ($perUnit->count() > 1)
            <div class="iku-ringkas flex items-center justify-between gap-2 px-1">
                <p class="text-sm text-slate-500">{{ $perUnit->count() }} unit kerja · {{ $totIku }} indikator</p>
                <div class="flex gap-2">
                    <button type="button" @click="$dispatch('iku-buka')" class="{{ $btnSm }}">Buka semua</button>
                    <button type="button" @click="$dispatch('iku-tutup')" class="{{ $btnSm }}">Tutup semua</button>
                </div>
            </div>
        @endif

        {{-- Per kelompok --}}
        @foreach ($perGrup as $gKey => $unitsDiGrup)
            @php
                $gIku = $unitsDiGrup->sum(fn($rows) => $rows->sum(fn($s) => $s->iku->count()));
            @endphp
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <h3 class="{{ $thead }} !text-slate-500">{{ $grupNama($gKey) }}</h3>
                    <span class="text-xs text-slate-500">{{ $unitsDiGrup->count() }} unit · {{ $gIku }} IKU</span>
                </header>

                <div class="divide-y divide-slate-100">
                    @foreach ($unitsDiGrup as $uid => $rows)
                        @php
                            $u = $unitMap[$uid] ?? null;
                            $nIku = $rows->sum(fn($s) => $s->iku->count());
                            $nSurat = $rows->sum(fn($s) => $s->iku->sum(fn($i) => $dipakai[$i->id] ?? 0));
                            $nKegUnit = ($kegiatan ?? collect())->get($uid, collect())->count();
                            // Tambah IKU gagal validasi: buka lagi baris isiannya di unit ini
                            $iniIkuGagal = $errors->any() && old('sasaran_id') && $rows->pluck('id')->contains((int) old('sasaran_id'));
                            $bukaIni = $iniIkuGagal || old('_form_sasaran') === 'unit-' . $uid;
                        @endphp

                        <div id="unit-{{ $uid }}" class="scroll-mt-20"
                            x-data="{ open: {{ $bukaAwal || $bukaIni ? 'true' : 'false' }} || location.hash === '#unit-{{ $uid }}', ubah: {{ (int) session('ikuUbahUnit') === (int) $uid || old('_form_sasaran') === 'unit-' . $uid || $iniIkuGagal ? 'true' : 'false' }}, tambahIku: {{ $iniIkuGagal ? (int) old('sasaran_id') : 'null' }}, tambahSk: false, tambahKeg: false }"
                            @iku-buka.window="open = true" @iku-tutup.window="open = false">

                            {{-- Baris unit --}}
                            <button type="button" @click="open = !open" :aria-expanded="open"
                                class="flex w-full items-center gap-4 px-5 py-4 text-left transition hover:bg-slate-50/80 focus:outline-none focus-visible:bg-slate-50">
                                <span class="shrink-0 rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">{{ $u->kode ?? '—' }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[15px] font-semibold text-slate-900">{{ $u->nama ?? 'Tanpa unit' }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $rows->count() }} sasaran · {{ $nSurat }} surat bertag{{ $nKegUnit ? ' · ' . $nKegUnit . ' kegiatan' : '' }}</span>
                                </span>
                                <span class="grid h-7 min-w-7 shrink-0 place-items-center rounded-full bg-blue-50 px-2 text-xs font-semibold text-blue-700" title="Jumlah IKU">{{ $nIku }}</span>
                                <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>

                            {{-- Isi unit: tabel ala dokumen PK, bisa langsung diubah (tombol "Ubah tabel") --}}
                            @include('iku._unit-tabel')
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </x-halaman-kartu>

    <script>
        // Isian sasaran baru (iku/_form-sasaran-baru): banyak sasaran, tiap sasaran banyak IKU, ditampilkan sebagai baris tabel
        window.ikuFormSasaran = function (awal, kodeMulai, wajibSatu) {
            return {
                seq: 0,
                sasaran: [],
                init() { this.sasaran = (awal || []).map((s) => this.blok(s)); },
                blok(s = {}) {
                    const iku = (s.iku && s.iku.length ? s.iku : [{ nomor: 1 }]);
                    return { id: ++this.seq, kode: s.kode || '', nama: s.nama || '',
                        iku: iku.map((r) => ({ id: ++this.seq, nomor: r.nomor ?? 1, nama: r.nama || '', target: r.target || '' })) };
                },
                get baris() {
                    const out = [];
                    this.sasaran.forEach((s, si) => {
                        s.iku.forEach((r, ri) => out.push({ key: r.id, tipe: 'iku', s, si, r, ri }));
                        out.push({ key: 't' + s.id, tipe: 'tambah', s, si });
                    });
                    return out;
                },
                get jumlahIku() { return this.sasaran.reduce((n, s) => n + s.iku.length, 0); },
                get bolehHapusSasaran() { return this.sasaran.length > 1 || !wajibSatu; },
                fokus(sel) { this.$nextTick(() => { const t = this.$root.querySelectorAll(sel); t[t.length - 1]?.focus(); }); },
                tambahSasaran() { this.sasaran.push(this.blok()); this.fokus('[data-sasaran]'); },
                hapusSasaran(si) { this.sasaran.splice(si, 1); },
                tambahIku(s) {
                    const maks = s.iku.reduce((m, r) => Math.max(m, parseInt(r.nomor) || 0), 0);
                    s.iku.push({ id: ++this.seq, nomor: maks + 1, nama: '', target: '' });
                    this.fokus('[data-iku]');
                },
                hapusIku(s, ri) { s.iku.splice(ri, 1); },
            };
        };
    </script>

    <style>
        .iku-doc tr.iku-baru td{background:#f8fbff}
        .iku-doc-wrap{overflow-x:auto;background:#fff;border:1px solid #94a3b8;border-radius:.25rem}
        .iku-doc{width:100%;min-width:34rem;border-collapse:collapse;font-size:.8125rem;line-height:1.35;color:#1e293b}
        .iku-doc th,.iku-doc td{border:1px solid #94a3b8;padding:.55rem .7rem;vertical-align:top;text-align:left}
        .iku-doc thead th{background:#cfe2f3;color:#0f172a;font-weight:700;text-align:center;text-transform:uppercase;letter-spacing:.02em;font-size:.75rem}
        .iku-doc .iku-doc-no{width:2.5rem;text-align:center}
        .iku-doc .iku-doc-target{width:7rem;text-align:center}
        .iku-doc .iku-doc-sasaran{width:30%}
        .iku-doc .iku-doc-kode{width:3.5rem;font-weight:600;white-space:nowrap}
        .iku-doc .iku-doc-uang{width:11rem;text-align:right;white-space:nowrap}
        .iku-doc tfoot td{background:#f8fafc}
        .iku-doc .iku-doc-jumlah{font-weight:700;text-align:center}
        .iku-doc tfoot .iku-doc-uang{text-align:right}
        .iku-doc .iku-doc-kosong{color:#94a3b8;font-style:italic}
        .iku-doc tr.iku-doc-off td{opacity:.55}
        .iku-doc-keg{min-width:0}
        .iku-doc-keg .iku-doc-uang{width:1%}
    </style>

<style>
    /* Toolbar Master IKU di layar kecil: kolom cari penuh, Tahun + Unit sebaris, tombol selebar layar */
    @media (max-width: 639px) {
        .iku-bar { flex-direction: column; align-items: stretch; }
        .iku-bar-form { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem; width: 100%; }
        .iku-bar-form .iku-cari { grid-column: 1 / -1; min-width: 0 !important; max-width: none !important; }
        .iku-bar-form select { width: 100% !important; max-width: none !important; min-width: 0; text-overflow: ellipsis; }
        .iku-bar-form .iku-aksi { grid-column: 1 / -1; }
        .iku-bar-form .iku-aksi button { flex: 1 1 auto; }
        .iku-tambah { width: 100%; }
        .iku-ringkas { flex-wrap: wrap; }
        .iku-ringkas button { white-space: nowrap; }
    }
    /* Panah pilihan Tahun/Unit tidak menimpa teks */
    .iku-bar-form select { padding-right: 2.25rem; }
</style>
</x-app-layout>
