{{--
Form Surat Tugas + pratinjau kertas A4 live (kolom kanan, digambar di browser dari isian form).
Variabel: $st, $disposisi, $disposisiAwal, $pegawai, $penandatangan, $pesertaAwal, $action, $method, $submit
--}}
@php
    $tgl = fn($v) => $v ? \Illuminate\Support\Carbon::parse($v)->toDateString() : '';
    $dipa = \App\Models\SuratTugas::dasarDipa((int) ($st->tanggal_mulai?->year ?? now()->year));

    $petaDisposisi = $disposisi->mapWithKeys(fn($s) => [
        $s->id => [
            'id' => $s->id,
            'label' => trim(($s->perihal ?: '(tanpa perihal)') . ' — ' . ($s->asal_surat ?: '') . ($s->nomor_surat ? ' · ' . $s->nomor_surat : '')),
            'kegiatan' => (string) $s->perihal,
            'tempat' => (string) $s->tempat,
            'mulai' => $tgl($s->tanggal_kegiatan),
            'selesai' => $tgl($s->tanggal_selesai),
            'dasar' => \App\Models\SuratTugas::dasarDariDisposisi($s),
        ],
    ]);

    $dasarAwal = old('dasar', $st->dasar ?: ($st->exists ? [] : [$dipa]));
    $pesertaForm = old('peserta', $pesertaAwal);

    $awal = [
        'disposisi' => (string) old('disposisi_surat_id', $st->disposisi_surat_id ?? ''),
        'nomor' => (string) old('nomor', $st->nomor),
        'tanggal_surat' => (string) old('tanggal_surat', $tgl($st->tanggal_surat)),
        'tempat_ttd' => (string) old('tempat_ttd', $st->tempat_ttd ?? 'Jakarta'),
        'kegiatan' => (string) old('kegiatan', $st->kegiatan),
        'tempat' => (string) old('tempat', $st->tempat),
        'mulai' => (string) old('tanggal_mulai', $tgl($st->tanggal_mulai)),
        'selesai' => (string) old('tanggal_selesai', $tgl($st->tanggal_selesai)),
        'dasar' => array_values((array) $dasarAwal),
        'ttdId' => (string) old('penandatangan_pegawai_id', $st->penandatangan_pegawai_id ?? ''),
        'ttdJabatan' => (string) old('penandatangan_jabatan', $st->penandatangan_jabatan),
        'ttdNama' => (string) old('penandatangan_nama', $st->penandatangan_nama),
        'peserta' => array_values(array_map(fn($p) => [
            'pegawai_id' => $p['pegawai_id'] ?? '',
            'nama' => $p['nama'] ?? '',
            'nip' => $p['nip'] ?? '',
            'golongan' => $p['golongan'] ?? '',
            'jabatan' => $p['jabatan'] ?? '',
            'status' => $p['status'] ?? '',
            'tanggal_mulai' => $p['tanggal_mulai'] ?? '',
            'tanggal_selesai' => $p['tanggal_selesai'] ?? '',
            'tgl' => !empty($p['tanggal_mulai']),
        ], (array) $pesertaForm)),
    ];

    $statusPegawai = fn($p) => str_contains(strtolower((string) $p->status_kepegawaian), 'non') ? 'Non PNS' : ($p->status_kepegawaian ? 'PNS' : '');
    $daftarPegawai = $pegawai->map(fn($p) => [
        'id' => $p->id,
        'nama' => (string) $p->nama,
        'nip' => (string) $p->nip,
        'status' => $statusPegawai($p),
        'golongan' => $statusPegawai($p) === 'Non PNS' ? '' : trim(($p->pangkat ? $p->pangkat . ' ' : '') . ($p->golongan ? '(' . $p->golongan . ')' : '')),
        'jabatan' => (string) $p->jabatan,
    ])->values();

    $daftarTtd = $penandatangan->mapWithKeys(fn($p) => [$p->id => [
        'id' => $p->id, 'nama' => (string) $p->nama, 'jabatan' => (string) ($p->unit_kerja ?: $p->jabatan),
    ]]);

    $inp = 'w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400';
    $lbl = 'mb-1 block text-xs font-semibold text-gray-600';
    $kartu = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5';
    $langkah = 'inline-flex h-7 w-7 flex-none items-center justify-center rounded-lg bg-blue-50 text-xs font-bold text-blue-700';
    $tbIkon = 'inline-flex h-7 w-7 flex-none items-center justify-center rounded-lg border border-gray-200 bg-white text-xs text-gray-500 hover:bg-gray-100 hover:text-gray-900 disabled:cursor-default disabled:opacity-30';
@endphp

<form method="POST" action="{{ $action }}" id="st-form"
    x-data="stForm(@js($awal), @js($petaDisposisi), @js($daftarPegawai), @js($daftarTtd), @js($dipa))">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 min-[1180px]:grid-cols-2">
        <div class="min-w-0 space-y-4">

            {{-- 1. Kegiatan dari disposisi --}}
            <section class="{{ $kartu }}">
                <div class="mb-4 flex items-start gap-3">
                    <span class="{{ $langkah }}">1</span>
                    <div>
                        <h3 class="text-[15px] font-semibold leading-tight text-gray-800">Kegiatan dari Disposisi</h3>
                        <p class="mt-0.5 text-xs text-gray-400">Pilih surat disposisinya, nanti kegiatan, tanggal, tempat, dan dasar surat terisi sendiri.</p>
                    </div>
                </div>
                <label class="block">
                    <span class="{{ $lbl }}">Surat disposisi</span>
                    <select name="disposisi_surat_id" id="st-disposisi" class="{{ $inp }} js-searchable" data-allow-empty="1"
                        data-placeholder="Cari surat disposisi…" x-model="f.disposisi" @change="pilihDisposisi()">
                        <option value="">— tanpa disposisi (isi manual) —</option>
                        @foreach ($petaDisposisi as $d)
                            <option value="{{ $d['id'] }}" @selected((string) $awal['disposisi'] === (string) $d['id'])>{{ $d['label'] }}</option>
                        @endforeach
                    </select>
                    <small class="mt-1 block text-[11px] text-gray-400">Cuma disposisi unit kamu. Boleh dikosongkan lalu diisi manual.</small>
                </label>
            </section>

            {{-- 2. Surat & kegiatan --}}
            <section class="{{ $kartu }}">
                <div class="mb-4 flex items-start gap-3">
                    <span class="{{ $langkah }}">2</span>
                    <h3 class="text-[15px] font-semibold leading-tight text-gray-800">Surat &amp; Kegiatan</h3>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="block min-w-0"><span class="{{ $lbl }}">Nomor surat tugas</span>
                        <input type="text" name="nomor" x-model="f.nomor" required maxlength="100" class="{{ $inp }}" placeholder="${nomor_naskah}">
                        <span class="mt-1 block text-[11px] text-gray-400">Wajib diisi. Biarkan <code class="rounded bg-gray-100 px-1">${nomor_naskah}</code> bila nomor diisi otomatis oleh Srikandi.</span></label>
                    <label class="block min-w-0"><span class="{{ $lbl }}">Tanggal surat</span>
                        <input type="date" name="tanggal_surat" x-model="f.tanggal_surat" required class="{{ $inp }}"></label>
                    <label class="block min-w-0 sm:col-span-2"><span class="{{ $lbl }}">Kegiatan</span>
                        <textarea name="kegiatan" x-model="f.kegiatan" required rows="2" maxlength="1000" class="{{ $inp }} resize-y"></textarea></label>
                    <label class="block min-w-0 sm:col-span-2"><span class="{{ $lbl }}">Tempat</span>
                        <input type="text" name="tempat" x-model="f.tempat" maxlength="500" class="{{ $inp }}" placeholder="Hotel / lokasi, kota"></label>
                    <label class="block min-w-0"><span class="{{ $lbl }}">Tanggal mulai</span>
                        <input type="date" name="tanggal_mulai" x-model="f.mulai" required class="{{ $inp }}"></label>
                    <label class="block min-w-0"><span class="{{ $lbl }}">Sampai tanggal (opsional)</span>
                        <input type="date" name="tanggal_selesai" x-model="f.selesai" :min="f.mulai" class="{{ $inp }}">
                        <small class="mt-1 block text-[11px] text-gray-400">Kegiatannya cuma sehari? Kosongkan aja.</small></label>
                </div>
            </section>

            {{-- 3. Dasar --}}
            <section class="{{ $kartu }}">
                <div class="mb-4 flex items-start gap-3">
                    <span class="{{ $langkah }}">3</span>
                    <div>
                        <h3 class="text-[15px] font-semibold leading-tight text-gray-800">Dasar</h3>
                        <p class="mt-0.5 text-xs text-gray-400">Bakal tampil sebagai butir "Dasar" di surat. Bisa diubah atau ditambah.</p>
                    </div>
                </div>
                <div class="space-y-2">
                    <template x-for="(d, i) in f.dasar" :key="i">
                        <div class="flex items-start gap-2">
                            <span class="mt-2 w-5 flex-none text-right text-xs font-semibold text-gray-400" x-text="(i + 1) + '.'"></span>
                            <textarea :name="'dasar[' + i + ']'" x-model="f.dasar[i]" rows="2" maxlength="1000" class="{{ $inp }} flex-1 resize-y"></textarea>
                            <button type="button" class="{{ $tbIkon }} mt-1 hover:!border-red-200 hover:!bg-red-50 hover:!text-red-600" @click="f.dasar.splice(i, 1)" aria-label="Hapus dasar">✕</button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="f.dasar.push('')"
                    class="mt-3 w-full rounded-xl border-[1.5px] border-dashed border-slate-300 bg-white py-2 text-xs font-semibold text-blue-600 hover:border-blue-300 hover:bg-blue-50"><span class="inline-flex items-center justify-center gap-1.5"><svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg><span>Tambah dasar</span></span></button>
            </section>

            {{-- 4. Peserta --}}
            <section class="{{ $kartu }}">
                <div class="mb-4 flex items-start gap-3">
                    <span class="{{ $langkah }}">4</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-[15px] font-semibold leading-tight text-gray-800">Pegawai yang Ditugaskan <span class="font-normal text-gray-400" x-text="'(' + f.peserta.length + ')'"></span></h3>
                        <p class="mt-0.5 text-xs text-gray-400">Wajib. 1 orang = surat perorangan, lebih dari 1 = surat + lampiran daftar. Seret untuk mengatur urutan.</p>
                    </div>
                </div>

                {{-- Picker --}}
                <div class="relative" @click.outside="buka = false" @keydown.escape.window="buka = false">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" /></svg>
                        <input type="text" x-model="cari" @focus="buka = true" @input="buka = true" @keydown.enter.prevent="tambahPertama()"
                            placeholder="Cari nama / NIP lalu klik untuk menambah…" autocomplete="off" class="{{ $inp }} pl-9">
                    </div>

                    <div x-show="buka" x-cloak x-transition.opacity
                        class="absolute inset-x-0 top-full z-30 mt-1.5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl">
                        <div class="flex gap-1 border-b border-gray-100 bg-gray-50 p-1.5">
                            <template x-for="t in [['semua', 'Semua'], ['PNS', 'PNS'], ['Non PNS', 'Non PNS']]" :key="t[0]">
                                <button type="button" @click="tab = t[0]"
                                    :class="tab === t[0] ? 'bg-white text-blue-700 shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                                    class="rounded-lg px-3 py-1 text-xs font-semibold" x-text="t[1]"></button>
                            </template>
                        </div>
                        <div class="max-h-64 overflow-y-auto overscroll-contain p-1">
                            <template x-for="g in kelompok()" :key="g.nama">
                                <div>
                                    <div class="sticky top-0 bg-white px-2.5 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400" x-text="g.nama + ' (' + g.isi.length + ')'"></div>
                                    <template x-for="p in g.isi" :key="p.id">
                                        <button type="button" @click="toggle(p)"
                                            class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-left hover:bg-slate-50">
                                            <span class="flex h-4 w-4 flex-none items-center justify-center rounded border text-[10px] text-white"
                                                :class="sudah(p) ? 'border-blue-600 bg-blue-600' : 'border-gray-300 bg-white'"><span x-show="sudah(p)">✓</span></span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-[13px] font-medium text-gray-800" x-text="p.nama"></span>
                                                <span class="block truncate text-[11px] text-gray-400" x-text="[p.nip, p.jabatan].filter(Boolean).join(' · ')"></span>
                                            </span>
                                        </button>
                                    </template>
                                </div>
                            </template>
                            <div x-show="kelompok().length === 0" class="px-3 py-5 text-center text-xs text-gray-400">Nggak ada pegawai yang cocok.</div>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50 px-3 py-1.5 text-[11px] text-gray-400">
                            <span>Klik lagi untuk melepas pilihan</span>
                            <button type="button" class="rounded-lg bg-blue-600 px-3 py-1 font-semibold text-white hover:bg-blue-700" @click="selesaiPilih()">Selesai</button>
                        </div>
                    </div>
                </div>

                {{-- Terpilih (bisa diseret) --}}
                <div class="mt-3 space-y-1.5">
                    <template x-for="(p, i) in f.peserta" :key="(p.pegawai_id || 'x') + '-' + i">
                        <div :draggable="dragAktif" @dragstart="mulaiDrag(i, $event)" @dragover.prevent="dragOver = i" @drop.prevent="lepas(i)" @dragend="reset()"
                            class="rounded-xl border bg-slate-50 px-2 py-1.5"
                            :class="dragOver === i && dragDari !== null && dragDari !== i ? 'border-blue-400 bg-blue-50' : 'border-gray-200'">
                            <input type="hidden" :name="'peserta[' + i + '][pegawai_id]'" :value="p.pegawai_id">
                            <input type="hidden" :name="'peserta[' + i + '][nama]'" :value="p.nama">
                            <input type="hidden" :name="'peserta[' + i + '][nip]'" :value="p.nip">
                            <input type="hidden" :name="'peserta[' + i + '][golongan]'" :value="p.golongan">
                            <input type="hidden" :name="'peserta[' + i + '][jabatan]'" :value="p.jabatan">
                            <template x-if="p.tgl"><span>
                                <input type="hidden" :name="'peserta[' + i + '][tanggal_mulai]'" :value="p.tanggal_mulai">
                                <input type="hidden" :name="'peserta[' + i + '][tanggal_selesai]'" :value="p.tanggal_selesai">
                            </span></template>

                            <div class="flex items-center gap-2">
                                <button type="button" title="Seret untuk mengubah urutan" aria-label="Seret"
                                    class="flex h-7 w-5 flex-none cursor-grab items-center justify-center text-gray-300 hover:text-gray-500 active:cursor-grabbing"
                                    @mousedown="dragAktif = true" @mouseup="dragAktif = false" @touchstart.passive="dragAktif = false">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><circle cx="7" cy="5" r="1.4" /><circle cx="13" cy="5" r="1.4" /><circle cx="7" cy="10" r="1.4" /><circle cx="13" cy="10" r="1.4" /><circle cx="7" cy="15" r="1.4" /><circle cx="13" cy="15" r="1.4" /></svg>
                                </button>
                                <span class="w-5 flex-none text-right text-xs font-semibold text-gray-400" x-text="i + 1"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="truncate text-[13px] font-semibold text-gray-800" x-text="p.nama"></span>
                                        <span x-show="p.status" class="flex-none rounded-full px-1.5 py-px text-[10px] font-bold"
                                            :class="p.status === 'PNS' ? 'bg-blue-50 text-blue-700' : 'bg-orange-50 text-orange-700'" x-text="p.status"></span>
                                    </div>
                                    <div class="truncate text-[11px] text-gray-400" x-text="[p.nip, p.jabatan].filter(Boolean).join(' · ') || '—'"></div>
                                </div>
                                <button type="button" class="{{ $tbIkon }}" :class="p.tgl ? '!border-blue-300 !bg-blue-50 !text-blue-600' : ''" title="Atur tanggal khusus peserta ini" @click="p.tgl = !p.tgl; if (!p.tgl) { p.tanggal_mulai = ''; p.tanggal_selesai = ''; }">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M5 11h14M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z" /></svg>
                                </button>
                                <button type="button" class="{{ $tbIkon }}" :disabled="i === 0" @click="geser(i, -1)" aria-label="Naik">↑</button>
                                <button type="button" class="{{ $tbIkon }}" :disabled="i === f.peserta.length - 1" @click="geser(i, 1)" aria-label="Turun">↓</button>
                                <button type="button" class="{{ $tbIkon }} hover:!border-red-200 hover:!bg-red-50 hover:!text-red-600" @click="f.peserta.splice(i, 1)" aria-label="Hapus">✕</button>
                            </div>

                            <div x-show="p.tgl" x-cloak class="mt-1.5 grid grid-cols-1 gap-2 pl-7 sm:grid-cols-2">
                                <label class="block"><span class="{{ $lbl }}">Mulai</span>
                                    <input type="date" x-model="p.tanggal_mulai" :min="f.mulai" class="{{ $inp }} !py-1.5"></label>
                                <label class="block"><span class="{{ $lbl }}">Sampai (opsional)</span>
                                    <input type="date" x-model="p.tanggal_selesai" :min="p.tanggal_mulai" class="{{ $inp }} !py-1.5"></label>
                            </div>
                        </div>
                    </template>
                    <div x-show="f.peserta.length === 0" x-cloak class="rounded-xl border border-dashed border-gray-300 px-3 py-5 text-center text-xs text-gray-400">
                        Belum ada pegawai yang dipilih. Cari namanya di atas, lalu klik.
                    </div>
                </div>
            </section>

            {{-- 5. Penandatangan --}}
            <section class="{{ $kartu }}">
                <div class="mb-4 flex items-start gap-3">
                    <span class="{{ $langkah }}">5</span>
                    <div>
                        <h3 class="text-[15px] font-semibold leading-tight text-gray-800">Penandatangan</h3>
                        <p class="mt-0.5 text-xs text-gray-400">Diambil dari Data Pegawai dengan role <b>Penanggung Jawab Kegiatan</b>.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="block min-w-0 sm:col-span-2"><span class="{{ $lbl }}">Nama penandatangan</span>
                        <select name="penandatangan_pegawai_id" required class="{{ $inp }} js-searchable" data-placeholder="Pilih penandatangan…"
                            x-model="f.ttdId" @change="pilihTtd()">
                            <option value="">— pilih —</option>
                            @foreach ($daftarTtd as $t)
                                <option value="{{ $t['id'] }}" @selected((string) $awal['ttdId'] === (string) $t['id'])>{{ $t['nama'] }}</option>
                            @endforeach
                        </select>
                        @if ($daftarTtd->isEmpty())
                            <small class="mt-1 block text-[11px] text-red-600">Belum ada pegawai ber-role Penanggung Jawab Kegiatan. Atur dulu di Data Pegawai, ya.</small>
                        @endif
                    </label>
                    <input type="hidden" name="penandatangan_nama" :value="f.ttdNama">
                    <label class="block min-w-0"><span class="{{ $lbl }}">Tempat penandatanganan</span>
                        <input type="text" name="tempat_ttd" x-model="f.tempat_ttd" maxlength="100" class="{{ $inp }}"></label>
                    <label class="block min-w-0"><span class="{{ $lbl }}">Jabatan pada tanda tangan</span>
                        <textarea name="penandatangan_jabatan" x-model="f.ttdJabatan" required rows="2" maxlength="255" class="{{ $inp }} resize-y"></textarea></label>
                </div>
            </section>

            <div class="flex flex-wrap justify-end gap-2">
                <a href="{{ route('surat-tugas.index') }}" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali</a>
                @if ($st->exists)
                    <x-tombol-aksi jenis="pdf" ukuran="md" :href="route('surat-tugas.pdf', $st)" target="_blank">Unduh PDF</x-tombol-aksi>
                @endif
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">{{ $submit }}</button>
            </div>
        </div>

        @include('surat-tugas._pratinjau')
    </div>
</form>

<script>
    function stForm(awal, petaDisposisi, pegawai, petaTtd, dipaBawaan) {
        const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        // 'YYYY-MM-DD' -> {y, m, d}; null kalau kosong / tidak valid
        const baca = (s) => {
            const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(s || '');
            return m ? { y: +m[1], m: +m[2], d: +m[3] } : null;
        };
        const panjang = (s) => { const a = baca(s); return a ? a.d + ' ' + BULAN[a.m - 1] + ' ' + a.y : ''; };
        // Sama dengan App\Support\Tanggal::rentang
        const rentang = (mulai, selesai) => {
            const a = baca(mulai), b = baca(selesai);
            if (!a) return '';
            if (!b || (a.y === b.y && a.m === b.m && a.d === b.d)) return a.d + ' ' + BULAN[a.m - 1] + ' ' + a.y;
            if (a.y === b.y && a.m === b.m) return a.d + ' - ' + b.d + ' ' + BULAN[b.m - 1] + ' ' + b.y;
            if (a.y === b.y) return a.d + ' ' + BULAN[a.m - 1] + ' - ' + b.d + ' ' + BULAN[b.m - 1] + ' ' + b.y;
            return a.d + ' ' + BULAN[a.m - 1] + ' ' + a.y + ' - ' + b.d + ' ' + BULAN[b.m - 1] + ' ' + b.y;
        };

        return {
            f: awal, peta: petaDisposisi, pegawai: pegawai, petaTtd: petaTtd,
            cari: '', tab: 'semua', buka: false,
            dragAktif: false, dragDari: null, dragOver: null,

            // Data surat dalam bentuk yang sama dengan SuratTugasDokumen::susun() (dipakai pratinjau)
            get dok() {
                const f = this.f;
                const peserta = f.peserta.filter((p) => (p.nama || '').trim() !== '').map((p) => {
                    const pm = p.tanggal_mulai || f.mulai;
                    const ps = p.tanggal_mulai ? p.tanggal_selesai : f.selesai;
                    return {
                        nama: p.nama.trim(), nip: (p.nip || '').trim(),
                        golongan: (p.golongan || '').trim() || '-', jabatan: (p.jabatan || '').trim(),
                        tanggal: rentang(pm, ps),
                    };
                });
                const a = baca(f.mulai);
                return {
                    nomor: (f.nomor || '').trim(),
                    tempatTtd: (f.tempat_ttd || '').trim() || 'Jakarta',
                    tglSurat: panjang(f.tanggal_surat),
                    kegiatan: (f.kegiatan || '').trim(),
                    tempat: (f.tempat || '').trim(),
                    rentang: rentang(f.mulai, f.selesai),
                    tahun: a ? a.y : new Date().getFullYear(),
                    dasar: f.dasar.map((x) => (x || '').trim()).filter(Boolean),
                    peserta: peserta,
                    tunggal: peserta.length === 1,
                    jamak: peserta.length > 1,
                    ttdJabatan: (f.ttdJabatan || '').trim(),
                    ttdNama: (f.ttdNama || '').trim(),
                };
            },

            // ---- disposisi & penandatangan
            pilihDisposisi() {
                const d = this.peta[this.f.disposisi];
                if (!d) return;
                this.f.kegiatan = d.kegiatan || this.f.kegiatan;
                this.f.tempat = d.tempat || this.f.tempat;
                if (d.mulai) { this.f.mulai = d.mulai; this.f.selesai = d.selesai || ''; }
                const dipa = this.f.dasar.find((x) => /DIPA/i.test(x)) || dipaBawaan;
                this.f.dasar = [dipa, d.dasar].filter(Boolean);
            },
            pilihTtd() {
                const t = this.petaTtd[this.f.ttdId];
                if (!t) return;
                this.f.ttdNama = t.nama;
                this.f.ttdJabatan = t.jabatan;
            },

            // ---- picker pegawai
            sudah(p) { return this.f.peserta.some((x) => String(x.pegawai_id) === String(p.id)); },
            saring() {
                const q = this.cari.trim().toLowerCase();
                return this.pegawai.filter((p) =>
                    (this.tab === 'semua' || p.status === this.tab) &&
                    (q === '' || (p.nama + ' ' + p.nip + ' ' + p.jabatan).toLowerCase().includes(q)));
            },
            kelompok() {
                const hasil = this.saring();
                return [['PNS', 'PNS (ASN)'], ['Non PNS', 'Non PNS'], ['', 'Status belum diisi']]
                    .map(([k, nama]) => ({ nama: nama, isi: hasil.filter((p) => p.status === k) }))
                    .filter((g) => g.isi.length > 0);
            },
            toggle(p) {
                const i = this.f.peserta.findIndex((x) => String(x.pegawai_id) === String(p.id));
                if (i >= 0) { this.f.peserta.splice(i, 1); return; }
                this.f.peserta.push({
                    pegawai_id: p.id, nama: p.nama, nip: p.nip, golongan: p.golongan, jabatan: p.jabatan,
                    status: p.status, tanggal_mulai: '', tanggal_selesai: '', tgl: false,
                });
            },
            tambahPertama() {
                const p = this.saring().find((x) => !this.sudah(x));
                if (p) this.toggle(p);
            },

            // ---- pratinjau: gulir ke halaman surat / lampiran
            lihatHalaman(h) {
                // Tunggu x-show + ResizeObserver menghitung ulang tinggi stage dulu
                setTimeout(() => {
                    const box = this.$refs.pvBox;
                    const el = h === 'lampiran' ? this.$refs.halLampiran : this.$refs.halSurat;
                    if (!box || !el) return;
                    if (window.innerWidth < 1180) document.getElementById('st-pv')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    const top = el.getBoundingClientRect().top - box.getBoundingClientRect().top + box.scrollTop - 12;
                    box.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                }, 80);
            },
            selesaiPilih() {
                this.buka = false;
                if (this.dok.peserta.length) this.lihatHalaman(this.dok.jamak ? 'lampiran' : 'surat');
            },

            // ---- urutan: seret atau tombol naik/turun
            geser(i, arah) {
                const j = i + arah;
                if (j < 0 || j >= this.f.peserta.length) return;
                const [m] = this.f.peserta.splice(i, 1);
                this.f.peserta.splice(j, 0, m);
            },
            mulaiDrag(i, e) {
                this.dragDari = i;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(i));
            },
            lepas(i) {
                if (this.dragDari !== null && this.dragDari !== i) {
                    const [m] = this.f.peserta.splice(this.dragDari, 1);
                    this.f.peserta.splice(i, 0, m);
                }
                this.reset();
            },
            reset() { this.dragDari = null; this.dragOver = null; this.dragAktif = false; },
        };
    }
</script>
