{{--
Form Perjanjian Kinerja + preview live (kolom kanan).
Dipakai oleh create.blade.php dan edit.blade.php.

Variabel: $pk, $pejabatList, $action, $method, $submitLabel
Opsional: $unitList (Unit), $pejabatUnit (pejabat.id => unit_id), $ikuMaster ([tahun => [sasaran...]]),
$kegiatanMaster ([tahun => [{unit_id, uraian, anggaran}]]).
Kalau $unitList / $pejabatUnit tidak dikirim controller, diambil langsung di sini.
Tiap sasaran di $ikuMaster sebaiknya membawa 'unit_id' supaya bisa difilter per unit.
Tabel lampiran (sasaran & kegiatan) dikelola Alpine lalu dikirim sebagai JSON
lewat input tersembunyi sasaran_json & kegiatan_json.
--}}
@php
    $dariOld = fn($key, $default) => old($key) !== null ? json_decode(old($key), true) : $default;

    // ---------- Unit & pejabat per unit ----------
    $unitList = collect($unitList ?? \App\Models\Unit::orderBy('urutan')->get(['id', 'kode', 'nama', 'jenis', 'parent_id']));
    $pejabatUnit = $pejabatUnit ?? \Illuminate\Support\Facades\DB::table('pejabat')->pluck('unit_id', 'id');

    $grupUnit = function ($u) {
        return match ($u->jenis) {
            'deputi' => 'D' . $u->id,
            'sesdep', 'asdep' => 'D' . $u->parent_id,
            'sekretariat', 'biro' => 'S',
            default => 'P',
        };
    };
    $grupUnitNama = function ($key) use ($unitList) {
        return match (true) {
            $key === 'P' => 'Pimpinan, Staf Ahli, dan Inspektorat',
            $key === 'S' => 'Sekretariat dan Biro',
            default => optional($unitList->firstWhere('id', (int) substr($key, 1)))->nama ?? 'Deputi',
        };
    };
    $opsiUnit = [];
    foreach ($unitList as $u) {
        $opsiUnit[$grupUnit($u)][] = $u;
    }

    $unitGrup = collect($opsiUnit)->map(fn($list, $key) => [
        'label' => $grupUnitNama($key),
        'items' => collect($list)->map(fn($u) => ['id' => (string) $u->id, 'kode' => (string) $u->kode, 'nama' => (string) $u->nama])->values(),
    ])->values();
    $awal = [
        'tahun' => (int) old('tahun', $pk->tahun),
        'judul' => (string) old('judul_jabatan', $pk->judul_jabatan),
        'p1' => [
            'id' => (string) old('pihak1_pejabat_id', $pk->pihak1_pejabat_id),
            'nama' => (string) old('pihak1_nama', $pk->pihak1_nama),
            'jabatan' => (string) old('pihak1_jabatan', $pk->pihak1_jabatan),
        ],
        'p2' => [
            'id' => (string) old('pihak2_pejabat_id', $pk->pihak2_pejabat_id),
            'nama' => (string) old('pihak2_nama', $pk->pihak2_nama),
            'jabatan' => (string) old('pihak2_jabatan', $pk->pihak2_jabatan),
        ],
        'tempat' => (string) old('tempat', $pk->tempat ?? 'Jakarta'),
        'tanggal' => (string) old('tanggal', $pk->tanggal),
        'sasaran' => $dariOld('sasaran_json', $pk->sasaran ?? []) ?: [],
        'kegiatan' => $dariOld('kegiatan_json', $pk->kegiatan ?? []) ?: [],
    ];

    // Unit awal = unit pejabat Pihak Pertama (untuk halaman ubah / old input)
    $awal['unit_id'] = $awal['p1']['id'] !== '' ? (string) ($pejabatUnit[(int) $awal['p1']['id']] ?? '') : '';

    $unitJs = $unitList->map(fn($u) => ['id' => $u->id, 'kode' => $u->kode, 'nama' => $u->nama, 'parent_id' => $u->parent_id])->values();

    $bolehKelolaPejabat = in_array(auth()->user()?->role, ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], true);
@endphp

@include('perjanjian-kinerja._gaya')

<div x-data="pkForm(@js($awal), @js($pejabatList), @js($ikuMaster ?? []), @js($unitJs), @js($pejabatUnit), @js($kegiatanMaster ?? []))"
    x-init="mulai()" class="pk-grid">

    {{-- ===================== KOLOM KIRI: FORM ===================== --}}
    <form method="POST" action="{{ $action }}" class="space-y-5 min-w-0">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <input type="hidden" name="sasaran_json" :value="JSON.stringify(dataSasaran())">
        <input type="hidden" name="kegiatan_json" :value="JSON.stringify(dataKegiatan())">

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <div class="font-semibold mb-1">Periksa kembali isian berikut:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach (collect($errors->all())->unique() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ---------- 1. Identitas dokumen ---------- --}}
        <section class="pk-card">
            <div class="pk-card-head">
                <span class="pk-step">1</span>
                <div>
                    <h3>Identitas Dokumen</h3>
                    <p>Judul otomatis mengikuti jabatan Pihak Pertama, bisa diubah.</p>
                </div>
            </div>

            <div class="pk-row pk-row-3">
                <label class="pk-field">
                    <span>Tahun</span>
                    <input type="number" name="tahun" x-model.number="tahun" min="2000" max="2100" required
                        class="pk-input">
                </label>
                <label class="pk-field pk-span-2">
                    <span>Jabatan pada judul</span>
                    <input type="text" name="judul_jabatan" x-model="judul" @input="judulManual = true" required
                        class="pk-input" placeholder="mis. Sekretaris Kementerian Koordinator Bidang Pangan">
                    <small x-show="judulManual" x-cloak>
                        Diisi manual.
                        <button type="button" class="pk-link" @click="judulManual = false; judul = p1.jabatan">Ikuti
                            jabatan Pihak Pertama</button>
                    </small>
                </label>
            </div>
        </section>

        {{-- ---------- 2. Para pihak ---------- --}}
        <section class="pk-card">
            <div class="pk-card-head">
                <span class="pk-step">2</span>
                <div class="flex-1">
                    <h3>Para Pihak</h3>
                    <p>Pilih unit dulu: Pihak Pertama, Pihak Kedua (atasan), dan IKU terisi otomatis. Semuanya tetap
                        bisa diubah.</p>
                </div>
                @if ($bolehKelolaPejabat)
                    <a href="{{ route('pk.pejabat.index') }}" target="_blank" class="pk-link text-xs">Kelola Data
                        Pejabat ↗</a>
                @endif
            </div>

            {{-- Pilih unit (hanya pembantu isian, tidak ikut dikirim) --}}
            <div class="pk-pihak">
                @include('perjanjian-kinerja._pilih-unit', ['unitGrup' => $unitGrup])
                <template x-for="c in catatan" :key="c.teks">
                    <p class="mt-1 text-xs" :class="c.t === 'warn' ? 'text-amber-700' : 'text-gray-500'"
                        x-text="c.teks"></p>
                </template>
            </div>

            @foreach ([1 => 'Pihak Pertama', 2 => 'Pihak Kedua'] as $no => $labelPihak)
                @php $key = 'p' . $no; @endphp
                <div class="pk-pihak">
                    <div class="pk-pihak-label">
                        <span>{{ $labelPihak }}</span>
                        @if ($no === 2)
                            <em>atasan Pihak Pertama</em>
                        @endif
                    </div>

                    <label class="pk-field">
                        <span>Pilih pejabat</span>
                        <select name="pihak{{ $no }}_pejabat_id" class="js-searchable pk-input"
                            @change="pilih({{ $no }}, $event.target.value)">
                            <option value="">— Isi manual —</option>
                            @foreach ($pejabatList as $pj)
                                <option value="{{ $pj->id }}" @selected((string) $awal[$key]['id'] === (string) $pj->id)>
                                    {{ $pj->nama }} — {{ $pj->jabatan }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <div class="pk-row pk-row-2">
                        <label class="pk-field">
                            <span>Nama (tanpa gelar)</span>
                            <input type="text" name="pihak{{ $no }}_nama" x-model="{{ $key }}.nama" required
                                class="pk-input">
                        </label>
                        <label class="pk-field">
                            <span>Jabatan</span>
                            <input type="text" name="pihak{{ $no }}_jabatan" x-model="{{ $key }}.jabatan"
                                @input="{{ $no === 1 ? 'ikutiJudul()' : '' }}" required class="pk-input">
                        </label>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- ---------- 3. Sasaran program & indikator ---------- --}}
        <section class="pk-card">
            <div class="pk-card-head">
                <span class="pk-step">3</span>
                <div class="flex-1">
                    <h3>Target Kinerja</h3>
                    <p>Sasaran program → indikator kinerja → target tahunan. Nomor indikator otomatis.</p>
                </div>
            </div>

            {{-- Isi cepat dari menu Master IKU (muncul kalau master IKU unit terpilih ada isinya) --}}
            <div class="pk-iku" x-show="tahunIku().length" x-cloak>
                <div class="pk-iku-teks">
                    <b>Ambil dari Master IKU &amp; Kegiatan</b>
                    <span>Isi tabel Sasaran, IKU, serta Kegiatan &amp; Anggaran unit dan tahun terpilih, lalu tetap bisa
                        diedit.</span>
                </div>
                <div class="pk-iku-aksi">
                    <select x-model="ikuTahun" class="pk-input" aria-label="Tahun Master IKU">
                        <template x-for="th in tahunIku()" :key="th">
                            <option :value="th" x-text="'IKU ' + th"></option>
                        </template>
                    </select>
                    <button type="button" class="pk-btn pk-btn-ghost pk-btn-sm" @click="isiDariIku()">Ambil</button>
                </div>
            </div>

            <div class="space-y-3">
                <template x-for="(s, si) in sasaran" :key="s._k">
                    <div class="pk-sasaran">
                        <div class="pk-sasaran-top">
                            <input type="text" x-model="s.kode" class="pk-input pk-kode" placeholder="SP.1"
                                aria-label="Kode sasaran">
                            <textarea x-model="s.uraian" rows="2" required class="pk-input pk-auto flex-1"
                                x-init="$nextTick(() => tinggi($el))" @input="tinggi($el)"
                                placeholder="Uraian sasaran program, mis. Terwujudnya Tata Kelola Kelembagaan ..."
                                aria-label="Uraian sasaran"></textarea>
                            <div class="pk-tools">
                                <button type="button" class="pk-icon" title="Naik" @click="geser(sasaran, si, -1)"
                                    :disabled="si === 0">↑</button>
                                <button type="button" class="pk-icon" title="Turun" @click="geser(sasaran, si, 1)"
                                    :disabled="si === sasaran.length - 1">↓</button>
                                <button type="button" class="pk-icon pk-icon-del" title="Hapus sasaran"
                                    @click="hapusSasaran(si)">✕</button>
                            </div>
                        </div>

                        <div class="pk-ind-head">
                            <span class="pk-ind-no">No</span>
                            <span class="flex-1">Indikator kinerja</span>
                            <span class="pk-ind-target">Target</span>
                            <span class="pk-ind-aksi"></span>
                        </div>
                        <template x-for="(ind, ii) in s.indikator" :key="ind._k">
                            <div class="pk-ind">
                                <span class="pk-ind-no" x-text="nomorIndikator(si, ii)"></span>
                                <textarea x-model="ind.uraian" rows="1" required class="pk-input pk-auto flex-1"
                                    x-init="$nextTick(() => tinggi($el))" @input="tinggi($el)"
                                    placeholder="mis. Opini BPK atas Laporan Keuangan"
                                    aria-label="Uraian indikator"></textarea>
                                <input type="text" x-model="ind.target" class="pk-input pk-ind-target"
                                    placeholder="WTP / 80%" aria-label="Target">
                                <span class="pk-ind-aksi">
                                    <button type="button" class="pk-icon pk-icon-del" title="Hapus indikator"
                                        @click="hapusIndikator(si, ii)">✕</button>
                                </span>
                            </div>
                        </template>
                        <button type="button" class="pk-add pk-add-sm" @click="tambahIndikator(si)">+ Indikator</button>
                    </div>
                </template>
            </div>

            <button type="button" class="pk-add mt-3" @click="tambahSasaran()">+ Tambah Sasaran Program</button>
        </section>

        {{-- ---------- 4. Kegiatan & anggaran ---------- --}}
        <section class="pk-card">
            <div class="pk-card-head">
                <span class="pk-step">4</span>
                <div class="flex-1">
                    <h3>Kegiatan &amp; Anggaran</h3>
                    <p>Opsional. Terisi otomatis dari master saat unit dipilih atau tombol Ambil ditekan. Kalau dikosongkan,
                        tabel kegiatan tidak dicetak.</p>
                </div>
            </div>

            <div class="space-y-2">
                <template x-for="(k, ki) in kegiatan" :key="k._k">
                    <div class="pk-keg">
                        <span class="pk-ind-no" x-text="ki + 1"></span>
                        <input type="text" x-model="k.uraian" required class="pk-input flex-1"
                            placeholder="mis. Peningkatan Pelayanan Manajemen Kinerja, Data, dan Informasi"
                            aria-label="Uraian kegiatan">
                        <div class="pk-rp">
                            <span>Rp</span>
                            <input type="text" inputmode="numeric" x-model="k.anggaran"
                                @input="k.anggaran = formatAngka($event.target.value)" class="pk-input" placeholder="0"
                                aria-label="Anggaran">
                        </div>
                        <span class="pk-tools">
                            <button type="button" class="pk-icon" title="Naik" @click="geser(kegiatan, ki, -1)"
                                :disabled="ki === 0">↑</button>
                            <button type="button" class="pk-icon pk-icon-del" title="Hapus kegiatan"
                                @click="kegiatan.splice(ki, 1)">✕</button>
                        </span>
                    </div>
                </template>
            </div>

            <div class="pk-total" x-show="kegiatan.length" x-cloak>
                <span>Jumlah anggaran</span>
                <b x-text="rupiah(totalAnggaran())"></b>
            </div>

            <button type="button" class="pk-add mt-3" @click="tambahKegiatan()">+ Tambah Kegiatan</button>
        </section>

        {{-- ---------- 5. Tempat & tanggal ---------- --}}
        <section class="pk-card">
            <div class="pk-card-head">
                <span class="pk-step">5</span>
                <div>
                    <h3>Tempat &amp; Tanggal Tanda Tangan</h3>
                    <p>Tulis "Januari 2026" untuk menyisakan ruang tanggal yang diisi tangan.</p>
                </div>
            </div>
            <div class="pk-row pk-row-2">
                <label class="pk-field">
                    <span>Tempat</span>
                    <input type="text" name="tempat" x-model="tempat" required class="pk-input">
                </label>
                <label class="pk-field">
                    <span>Tanggal</span>
                    <input type="text" name="tanggal" x-model="tanggal" class="pk-input" placeholder="Januari 2026">
                </label>
            </div>
        </section>

        {{-- ---------- Tombol ---------- --}}
        <div class="pk-actions">
            <a href="{{ route('pk.index') }}" class="pk-btn pk-btn-ghost">Kembali</a>
            @if ($pk->exists)
                <a href="{{ route('pk.pdf', $pk) }}" target="_blank" class="pk-btn pk-btn-ghost">Lihat PDF</a>
            @endif
            <button type="submit" class="pk-btn pk-btn-primary">{{ $submitLabel }}</button>
        </div>
        @if ($pk->exists)
            <p class="text-xs text-gray-400 text-right" style="margin-top: -.75rem;">PDF memakai data yang sudah disimpan.
            </p>
        @endif
    </form>

    {{-- ===================== KOLOM KANAN: PREVIEW ===================== --}}
    @include('perjanjian-kinerja._preview')
</div>

<script>
    // Komponen Alpine form PK. Didefinisikan global sebelum Alpine.start() (app.js dimuat sebagai module).
    window.pkForm = function (awal, pejabat, ikuMaster, units, pejabatUnit, kegiatanMaster) {
        let urut = 0;
        const k = () => ++urut;
        const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
        const digit = (v) => String(v ?? '').replace(/\D/g, '');

        return {
            pejabat: pejabat || [],
            units: units || [],
            pejabatUnit: pejabatUnit || {},
            unitId: String(awal.unit_id || ''),
            catatan: [],
            ikuMaster: (ikuMaster && !Array.isArray(ikuMaster)) ? ikuMaster : {},
            kegiatanMaster: (kegiatanMaster && !Array.isArray(kegiatanMaster)) ? kegiatanMaster : {},
            ikuTahun: '',
            tahun: awal.tahun,
            judul: awal.judul || '',
            judulManual: false,
            p1: awal.p1,
            p2: awal.p2,
            tempat: awal.tempat || 'Jakarta',
            tanggal: awal.tanggal || '',
            sasaran: [],
            kegiatan: [],

            mulai() {
                this.sasaran = (awal.sasaran || []).map((s) => ({
                    _k: k(),
                    kode: s.kode || '',
                    uraian: s.uraian || '',
                    indikator: (s.indikator || []).map((i) => ({ _k: k(), uraian: i.uraian || '', target: i.target || '' })),
                }));
                this.sasaran.forEach((s) => { if (!s.indikator.length) s.indikator.push(this.indikatorBaru()); });
                if (!this.sasaran.length) this.tambahSasaran();

                this.kegiatan = (awal.kegiatan || []).map((g) => ({
                    _k: k(),
                    uraian: g.uraian || '',
                    // 0 ditampilkan kosong supaya ketikan baru tidak menempel ke "0"
                    anggaran: Number(g.anggaran) ? this.formatAngka(g.anggaran) : '',
                }));

                // Tahun Master IKU default = tahun PK kalau ada, kalau tidak tahun terbaru
                const th = this.tahunIku();
                this.ikuTahun = th.includes(String(this.tahun)) ? String(this.tahun) : (th[0] || '');
                this.$watch('tahun', (v) => { if (this.tahunIku().includes(String(v))) this.ikuTahun = String(v); });
                this.$watch('unitId', () => {
                    const t = this.tahunIku();
                    if (!t.includes(this.ikuTahun)) this.ikuTahun = t.includes(String(this.tahun)) ? String(this.tahun) : (t[0] || '');
                });

                // Judul dianggap manual kalau beda dengan jabatan Pihak Pertama
                this.judulManual = !!this.judul && this.judul !== this.p1.jabatan;
                if (!this.judul) this.judul = this.p1.jabatan || '';
            },

            // ---------- unit -> pejabat & IKU ----------
            unitDari(id) { return this.units.find((u) => String(u.id) === String(id)); },
            unitPejabat(pj) {
                const v = pj.unit_id ?? this.pejabatUnit[pj.id];
                return v == null ? '' : String(v);
            },
            pejabatDi(unitId) {
                return this.pejabat.find((p) => this.unitPejabat(p) === String(unitId)) || null;
            },
            // Naik lewat induk sampai ketemu unit yang punya pejabat (Asdep -> Deputi, Biro -> Setmenko, Deputi -> Menko)
            atasanDari(unitId) {
                let u = this.unitDari(unitId);
                let guard = 0;
                while (u && u.parent_id && guard++ < 10) {
                    u = this.unitDari(u.parent_id);
                    const pj = u ? this.pejabatDi(u.id) : null;
                    if (pj) return { pj, unit: u };
                }
                return null;
            },
            // Select pejabat bisa dibungkus library pencarian (js-searchable); sinkronkan tampilannya.
            setSelect(no, id) {
                const el = document.querySelector('select[name="pihak' + no + '_pejabat_id"]'); if (!el) return;
                if (el.tomselect) { el.tomselect.setValue(String(id), true); return; }
                el.value = String(id);
                // Banyak widget pencarian menyegarkan tampilannya dari event ini
                el.dispatchEvent(new Event('change', { bubbles: true }));
                el.dispatchEvent(new Event('input', { bubbles: true }));
            },
            async pilihUnit(id) {
                this.unitId = id ? String(id) : '';
                this.catatan = [];
                if (!this.unitId) return;
                const unit = this.unitDari(this.unitId);

                const pj1 = this.pejabatDi(this.unitId);
                if (pj1) {
                    this.setSelect(1, pj1.id);
                    this.pilih(1, pj1.id);
                } else {
                    this.catatan.push({ t: 'warn', teks: 'Belum ada pejabat di unit ' + (unit ? unit.kode : '') + '. Pihak Pertama tidak diubah; isi manual atau tambahkan di Data Pejabat.' });
                }

                const at = this.atasanDari(this.unitId);
                if (at) {
                    this.setSelect(2, at.pj.id);
                    this.pilih(2, at.pj.id);
                    this.catatan.push({ t: 'ok', teks: 'Pihak Kedua: atasan di ' + at.unit.kode + '.' });
                } else {
                    this.catatan.push({ t: 'warn', teks: 'Tidak ada pejabat atasan di pohon unit. Pihak Kedua tidak diubah.' });
                }

                const th = this.tahunIku();
                if (!th.length) {
                    this.catatan.push({ t: 'warn', teks: 'Master IKU & kegiatan untuk unit ini belum ada. Isi Target Kinerja dan kegiatan manual.' });
                    return;
                }
                this.ikuTahun = th.includes(String(this.tahun)) ? String(this.tahun) : th[0];
                await this.isiDariIku();
            },

            // ---------- pihak ----------
            pilih(no, id) {
                const pihak = no === 1 ? this.p1 : this.p2;
                pihak.id = id;
                const pj = this.pejabat.find((p) => String(p.id) === String(id));
                if (!pj) return; // "Isi manual": nama/jabatan dibiarkan
                pihak.nama = pj.nama;
                pihak.jabatan = pj.jabatan;
                if (no === 1) this.ikutiJudul();
            },
            ikutiJudul() {
                if (!this.judulManual) this.judul = this.p1.jabatan;
            },

            // ---------- sasaran & indikator ----------
            indikatorBaru() { return { _k: k(), uraian: '', target: '' }; },
            tambahSasaran() {
                this.sasaran.push({ _k: k(), kode: 'SP.' + (this.sasaran.length + 1), uraian: '', indikator: [this.indikatorBaru()] });
            },
            async hapusSasaran(si) {
                const s = this.sasaran[si];
                const terisi = s.uraian.trim() || s.indikator.some((i) => i.uraian.trim());
                if (terisi) {
                    const o = { judul: 'Hapus sasaran program?', pesan: 'Indikator di dalamnya ikut terhapus dari form.', varian: 'merah', teksOk: 'Hapus' };
                    const ok = window.appDialog ? await window.appDialog.confirm(o) : window.confirm(o.judul);
                    if (!ok) return;
                }
                const idx = this.sasaran.indexOf(s);
                if (idx > -1) this.sasaran.splice(idx, 1);
                if (!this.sasaran.length) this.tambahSasaran();
            },
            tambahIndikator(si) { this.sasaran[si].indikator.push(this.indikatorBaru()); },
            hapusIndikator(si, ii) {
                const list = this.sasaran[si].indikator;
                list.splice(ii, 1);
                if (!list.length) list.push(this.indikatorBaru());
            },
            nomorIndikator(si, ii) {
                let n = 0;
                for (let i = 0; i < si; i++) n += this.sasaran[i].indikator.length;
                return n + ii + 1;
            },
            geser(list, i, arah) {
                const j = i + arah;
                if (j < 0 || j >= list.length) return;
                const [item] = list.splice(i, 1);
                list.splice(j, 0, item);
            },

            // Baris tabel lampiran (preview) dalam bentuk datar supaya rowspan gampang
            get barisTarget() {
                const out = [];
                let no = 0;
                this.sasaran.forEach((s) => {
                    s.indikator.forEach((ind, ii) => {
                        no++;
                        out.push({ key: s._k + '-' + ind._k, awal: ii === 0, n: s.indikator.length, s, ind, no });
                    });
                });
                return out;
            },

            // ---------- master IKU ----------
            // Sasaran Master IKU untuk satu tahun, disaring ke unit terpilih.
            // Kalau controller belum mengirim unit_id di sasarannya, semuanya dipakai apa adanya (perilaku lama).
            ikuUntukUnit(th) {
                const data = this.ikuMaster[th] || [];
                const adaUnit = data.some((s) => s.unit_id != null);
                if (!adaUnit) return data;
                if (!this.unitId) return [];
                return data.filter((s) => String(s.unit_id) === this.unitId);
            },
            // Kegiatan & anggaran master untuk satu tahun, disaring ke unit terpilih.
            kegiatanUntukUnit(th) {
                if (!this.unitId) return [];
                return (this.kegiatanMaster[th] || []).filter((g) => String(g.unit_id) === this.unitId);
            },
            // Tahun yang punya master IKU atau master kegiatan untuk unit terpilih (terbaru dulu).
            tahunIku() {
                const th = new Set([...Object.keys(this.ikuMaster), ...Object.keys(this.kegiatanMaster)]);
                return [...th].filter((t) => this.ikuUntukUnit(t).length || this.kegiatanUntukUnit(t).length).sort((a, b) => b - a);
            },
            async isiDariIku() {
                const data = this.ikuUntukUnit(this.ikuTahun);
                const keg = this.kegiatanUntukUnit(this.ikuTahun);
                if (!data.length && !keg.length) return;
                const terisi = (data.length && this.sasaran.some((s) => s.uraian.trim() || s.indikator.some((i) => i.uraian.trim())))
                    || (keg.length && this.kegiatan.some((g) => String(g.uraian || '').trim() || this.angka(g.anggaran)));
                if (terisi) {
                    const o = {
                        judul: 'Ganti isi form?',
                        pesan: 'Isi form akan diganti dengan data master ' + this.ikuTahun + ': '
                            + [data.length ? 'sasaran & indikator' : '', keg.length ? 'kegiatan & anggaran' : ''].filter(Boolean).join(' dan ') + '.',
                        teksOk: 'Ganti',
                    };
                    const ok = window.appDialog ? await window.appDialog.confirm(o) : window.confirm(o.judul);
                    if (!ok) return;
                }
                this.catatan = this.catatan.filter((c) => !c.teks.startsWith('Master IKU ') && !c.teks.startsWith('Master kegiatan '));
                if (data.length) {
                    this.sasaran = data.map((s) => ({
                        _k: k(),
                        kode: s.kode || '',
                        uraian: s.uraian || '',
                        indikator: (s.indikator || []).map((i) => ({ _k: k(), uraian: i.uraian || '', target: i.target || '' })),
                    }));
                    const nInd = this.sasaran.reduce((t, s) => t + s.indikator.length, 0);
                    this.catatan.push({ t: 'ok', teks: 'Master IKU ' + this.ikuTahun + ': ' + this.sasaran.length + ' sasaran, ' + nInd + ' IKU dimuat.' });
                }
                if (keg.length) {
                    this.kegiatan = keg.map((g) => ({ _k: k(), uraian: g.uraian || '', anggaran: this.formatAngka(String(g.anggaran || '')) }));
                    this.catatan.push({ t: 'ok', teks: 'Master kegiatan ' + this.ikuTahun + ': ' + this.kegiatan.length + ' kegiatan dimuat.' });
                }
            },

            // ---------- kegiatan ----------
            tambahKegiatan() { this.kegiatan.push({ _k: k(), uraian: '', anggaran: '' }); },
            formatAngka(v) { const d = digit(v); return d === '' ? '' : nf.format(Number(d)); },
            angka(v) { return Number(digit(v) || 0); },
            totalAnggaran() { return this.kegiatan.reduce((t, g) => t + this.angka(g.anggaran), 0); },
            rupiah(n) { return 'Rp' + nf.format(Math.round(Number(n) || 0)) + ',-'; },

            // Textarea ikut tinggi isinya
            tinggi(el) { el.style.height = 'auto'; el.style.height = el.scrollHeight + 2 + 'px'; },

            // ---------- preview ----------
            upper(s) { return String(s || '').toLocaleUpperCase('id-ID'); },
            tanggalKosong() { return !/^\s*\d/.test(this.tanggal || ''); },

            // ---------- kirim ----------
            dataSasaran() {
                return this.sasaran.map((s) => ({
                    kode: s.kode,
                    uraian: s.uraian,
                    indikator: s.indikator.map((i) => ({ uraian: i.uraian, target: i.target })),
                }));
            },
            dataKegiatan() {
                return this.kegiatan.map((g) => ({ uraian: g.uraian, anggaran: this.angka(g.anggaran) }));
            },
        };
    };
</script>