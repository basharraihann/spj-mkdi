{{--
Form Surat Tugas + pratinjau live (kolom kanan, template sama dengan PDF).
Variabel: $st, $disposisi, $disposisiAwal, $pegawai, $pesertaAwal, $action, $method, $submit
--}}
@include('perjanjian-kinerja._gaya')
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
        ]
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
        'ttdJabatan' => (string) old('penandatangan_jabatan', $st->penandatangan_jabatan),
        'ttdNama' => (string) old('penandatangan_nama', $st->penandatangan_nama),
        'peserta' => array_values(array_map(fn($p) => [
            'pegawai_id' => $p['pegawai_id'] ?? '',
            'nama' => $p['nama'] ?? '',
            'nip' => $p['nip'] ?? '',
            'golongan' => $p['golongan'] ?? '',
            'jabatan' => $p['jabatan'] ?? '',
            'tanggal_mulai' => $p['tanggal_mulai'] ?? '',
            'tanggal_selesai' => $p['tanggal_selesai'] ?? '',
        ], (array) $pesertaForm)),
    ];

    $daftarPegawai = $pegawai->map(fn($p) => [
        'id' => $p->id,
        'nama' => (string) $p->nama,
        'nip' => (string) $p->nip,
        'golongan' => trim(($p->pangkat ? $p->pangkat . ' ' : '') . ($p->golongan ? '(' . $p->golongan . ')' : '')),
        'jabatan' => (string) $p->jabatan,
    ])->values();
@endphp

<style>
    .st-peserta {
        display: flex;
        flex-direction: column;
        gap: .5rem;
        margin-top: .75rem;
    }

    .st-ps {
        border: 1px solid #e5e7eb;
        border-radius: .75rem;
        padding: .65rem .75rem;
        background: #fafcff;
    }

    .st-ps-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: .5rem;
    }

    .st-ps-nama {
        font-weight: 600;
        font-size: .85rem;
        color: #111827;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .st-ps-sub {
        font-size: .72rem;
        color: #6b7280;
        margin-top: .1rem;
        overflow-wrap: anywhere;
    }

    .st-x {
        flex: none;
        border: 0;
        background: transparent;
        color: #dc2626;
        cursor: pointer;
        font-size: .75rem;
        font-weight: 600;
        padding: .2rem .4rem;
    }

    .st-combo {
        position: relative;
    }

    .st-combo-list {
        position: absolute;
        z-index: 30;
        left: 0;
        right: 0;
        top: calc(100% + 4px);
        max-height: 15rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: .7rem;
        box-shadow: 0 10px 25px rgba(15, 23, 42, .12);
    }

    .st-combo-list button {
        display: block;
        width: 100%;
        text-align: left;
        padding: .5rem .75rem;
        border: 0;
        background: transparent;
        font-size: .82rem;
        cursor: pointer;
    }

    .st-combo-list button:hover,
    .st-combo-list button:focus {
        background: #eff6ff;
        outline: none;
    }

    .st-combo-list small {
        display: block;
        color: #9ca3af;
        font-size: .7rem;
    }

    .st-dasar {
        display: flex;
        gap: .4rem;
        align-items: flex-start;
        margin-bottom: .45rem;
    }

    .st-dasar textarea {
        flex: 1 1 auto;
    }

    .st-frame {
        width: 100%;
        height: 72vh;
        min-height: 460px;
        border: 0;
        background: #fff;
        display: block;
    }

    .st-tipe {
        display: inline-block;
        font-size: .68rem;
        font-weight: 700;
        padding: .12rem .5rem;
        border-radius: 999px;
        background: #ecfdf5;
        color: #047857;
    }
</style>

<form method="POST" action="{{ $action }}" id="st-form"
    x-data="stForm(@js($awal), @js($petaDisposisi), @js($daftarPegawai), @js(route('surat-tugas.pratinjau')))"
    x-init="init()">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="pk-grid">
        <div class="space-y-4" style="min-width:0;">

            {{-- 1. Dasar kegiatan dari disposisi --}}
            <section class="pk-card">
                <div class="pk-card-head"><span class="pk-step">1</span>
                    <div>
                        <h3>Kegiatan dari Disposisi</h3>
                        <p>Pilih surat disposisi: kegiatan, tanggal, tempat, dan dasar surat terisi otomatis.</p>
                    </div>
                </div>
                <label class="pk-field"><span>Surat disposisi</span>
                    <select name="disposisi_surat_id" id="st-disposisi" class="pk-input js-searchable"
                        data-allow-empty="1" data-placeholder="Cari surat disposisi…" x-model="f.disposisi"
                        @change="pilihDisposisi()">
                        <option value="">— tanpa disposisi (isi manual) —</option>
                        @foreach ($petaDisposisi as $d)
                            <option value="{{ $d['id'] }}" @selected((string) $awal['disposisi'] === (string) $d['id'])>
                                {{ $d['label'] }}</option>
                        @endforeach
                    </select>
                    <small>Hanya disposisi unit Anda. Bisa dikosongkan lalu diisi manual.</small>
                </label>
            </section>

            {{-- 2. Surat & kegiatan --}}
            <section class="pk-card">
                <div class="pk-card-head"><span class="pk-step">2</span>
                    <div>
                        <h3>Surat & Kegiatan</h3>
                    </div>
                </div>
                <div class="pk-row pk-row-2">
                    <label class="pk-field"><span>Nomor surat tugas</span>
                        <input type="text" name="nomor" x-model="f.nomor" required maxlength="100" class="pk-input"
                            placeholder="ST-…/…/2026"></label>
                    <label class="pk-field"><span>Tanggal surat</span>
                        <input type="date" name="tanggal_surat" x-model="f.tanggal_surat" required
                            class="pk-input"></label>
                    <label class="pk-field pk-span-2"><span>Kegiatan</span>
                        <textarea name="kegiatan" x-model="f.kegiatan" required rows="2" maxlength="1000"
                            class="pk-input"></textarea></label>
                    <label class="pk-field pk-span-2"><span>Tempat</span>
                        <input type="text" name="tempat" x-model="f.tempat" maxlength="500" class="pk-input"
                            placeholder="Hotel / lokasi, kota"></label>
                    <label class="pk-field"><span>Tanggal mulai</span>
                        <input type="date" name="tanggal_mulai" x-model="f.mulai" required class="pk-input"></label>
                    <label class="pk-field"><span>Sampai tanggal (opsional)</span>
                        <input type="date" name="tanggal_selesai" x-model="f.selesai" :min="f.mulai" class="pk-input">
                        <small>Kosong = kegiatan satu hari.</small></label>
                </div>
            </section>

            {{-- 3. Dasar --}}
            <section class="pk-card">
                <div class="pk-card-head"><span class="pk-step">3</span>
                    <div>
                        <h3>Dasar</h3>
                        <p>Tampil sebagai butir "Dasar" pada surat. Bisa diubah / ditambah.</p>
                    </div>
                </div>
                <template x-for="(d, i) in f.dasar" :key="i">
                    <div class="st-dasar">
                        <textarea :name="'dasar[' + i + ']'" x-model="f.dasar[i]" rows="2" maxlength="1000"
                            class="pk-input"></textarea>
                        <button type="button" class="st-x" @click="f.dasar.splice(i, 1)"
                            aria-label="Hapus dasar">Hapus</button>
                    </div>
                </template>
                <button type="button" class="pk-btn pk-btn-ghost pk-btn-sm" @click="f.dasar.push('')">+ Tambah
                    dasar</button>
            </section>

            {{-- 4. Peserta --}}
            <section class="pk-card">
                <div class="pk-card-head"><span class="pk-step">4</span>
                    <div>
                        <h3>Pegawai yang Ditugaskan</h3>
                        <p>1 orang = surat perorangan, lebih dari 1 = surat dengan lampiran daftar. <span
                                class="st-tipe"
                                x-text="f.peserta.length > 1 ? 'Template lampiran' : 'Template 1 orang'"></span></p>
                    </div>
                </div>

                <div class="st-combo" @click.outside="buka = false">
                    <input type="text" class="pk-input" placeholder="Cari nama / NIP pegawai…" x-model="cari"
                        @focus="buka = true" @input="buka = true" @keydown.escape="buka = false" autocomplete="off">
                    <div class="st-combo-list" x-show="buka" x-cloak>
                        <template x-for="p in hasilCari()" :key="p.id">
                            <button type="button" @click="tambah(p)">
                                <span x-text="p.nama"></span>
                                <small x-text="[p.nip, p.jabatan].filter(Boolean).join(' · ')"></small>
                            </button>
                        </template>
                        <div x-show="hasilCari().length === 0"
                            style="padding:.6rem .75rem;font-size:.8rem;color:#9ca3af;">Tidak ada pegawai cocok.</div>
                    </div>
                </div>

                <div class="st-peserta">
                    <template x-for="(p, i) in f.peserta" :key="i">
                        <div class="st-ps">
                            <input type="hidden" :name="'peserta[' + i + '][pegawai_id]'" :value="p.pegawai_id">
                            <div class="st-ps-top">
                                <div style="min-width:0;">
                                    <div class="st-ps-nama"><span x-text="(i + 1) + '. ' + p.nama"></span></div>
                                    <div class="st-ps-sub"
                                        x-text="[p.nip ? 'NIP ' + p.nip : '', p.golongan, p.jabatan].filter(Boolean).join(' · ')">
                                    </div>
                                </div>
                                <button type="button" class="st-x" @click="f.peserta.splice(i, 1)">Hapus</button>
                            </div>
                            <div class="pk-row pk-row-2" style="margin-top:.5rem;">
                                <label class="pk-field"><span>Nama</span><input type="text"
                                        :name="'peserta[' + i + '][nama]'" x-model="p.nama" required
                                        class="pk-input"></label>
                                <label class="pk-field"><span>NIP</span><input type="text"
                                        :name="'peserta[' + i + '][nip]'" x-model="p.nip" class="pk-input"></label>
                                <label class="pk-field"><span>Pangkat / Golongan</span><input type="text"
                                        :name="'peserta[' + i + '][golongan]'" x-model="p.golongan"
                                        class="pk-input"></label>
                                <label class="pk-field"><span>Jabatan</span><input type="text"
                                        :name="'peserta[' + i + '][jabatan]'" x-model="p.jabatan"
                                        class="pk-input"></label>
                                <label class="pk-field"><span>Mulai (opsional)</span><input type="date"
                                        :name="'peserta[' + i + '][tanggal_mulai]'" x-model="p.tanggal_mulai"
                                        class="pk-input"></label>
                                <label class="pk-field"><span>Sampai (opsional)</span><input type="date"
                                        :name="'peserta[' + i + '][tanggal_selesai]'" x-model="p.tanggal_selesai"
                                        :min="p.tanggal_mulai" class="pk-input"></label>
                            </div>
                        </div>
                    </template>
                    <div x-show="f.peserta.length === 0" style="font-size:.8rem;color:#9ca3af;">Belum ada pegawai
                        dipilih. Kosongkan tanggal peserta kalau mengikuti tanggal kegiatan.</div>
                </div>
            </section>

            {{-- 5. Penandatangan --}}
            <section class="pk-card">
                <div class="pk-card-head"><span class="pk-step">5</span>
                    <div>
                        <h3>Penandatangan</h3>
                    </div>
                </div>
                <div class="pk-row pk-row-2">
                    <label class="pk-field"><span>Tempat penandatanganan</span>
                        <input type="text" name="tempat_ttd" x-model="f.tempat_ttd" maxlength="100"
                            class="pk-input"></label>
                    <label class="pk-field"><span>Nama penandatangan</span>
                        <input type="text" name="penandatangan_nama" x-model="f.ttdNama" required maxlength="150"
                            class="pk-input"></label>
                    <label class="pk-field pk-span-2"><span>Jabatan penandatangan</span>
                        <textarea name="penandatangan_jabatan" x-model="f.ttdJabatan" required rows="2" maxlength="255"
                            class="pk-input"></textarea></label>
                </div>
            </section>

            <div class="pk-actions">
                <a href="{{ route('surat-tugas.index') }}" class="pk-btn pk-btn-ghost">Kembali</a>
                @if ($st->exists)
                    <a href="{{ route('surat-tugas.pdf', $st) }}" target="_blank" class="pk-btn pk-btn-ghost">Unduh PDF</a>
                @endif
                <button type="submit" class="pk-btn pk-btn-primary">{{ $submit }}</button>
            </div>
        </div>

        {{-- Pratinjau live --}}
        <div class="pk-preview-col">
            <div class="pk-card" style="padding:0;overflow:hidden;">
                <div class="pk-preview-head" style="padding:.8rem 1rem;border-bottom:1px solid #e5e7eb;">
                    <div>
                        <h3>Pratinjau Surat</h3>
                        <p x-text="memuat ? 'Memperbarui…' : 'Sama dengan hasil PDF'"></p>
                    </div>
                </div>
                <iframe class="st-frame" x-ref="frame" title="Pratinjau surat tugas" sandbox=""></iframe>
            </div>
        </div>
    </div>
</form>

<script>
    function stForm(awal, petaDisposisi, pegawai, urlPratinjau) {
        return {
            f: awal, peta: petaDisposisi, pegawai: pegawai, cari: '', buka: false, memuat: false, timer: null, ctrl: null,
            init() {
                this.$watch('f', () => this.jadwalkan(), { deep: true });
                this.segarkan();
            },
            hasilCari() {
                const q = this.cari.trim().toLowerCase();
                const sudah = new Set(this.f.peserta.map(p => String(p.pegawai_id)));
                return this.pegawai
                    .filter(p => !sudah.has(String(p.id)) && (q === '' || (p.nama + ' ' + p.nip).toLowerCase().includes(q)))
                    .slice(0, 40);
            },
            tambah(p) {
                this.f.peserta.push({ pegawai_id: p.id, nama: p.nama, nip: p.nip, golongan: p.golongan, jabatan: p.jabatan, tanggal_mulai: '', tanggal_selesai: '' });
                this.cari = ''; this.buka = false;
            },
            pilihDisposisi() {
                const d = this.peta[this.f.disposisi];
                if (!d) return;
                this.f.kegiatan = d.kegiatan || this.f.kegiatan;
                this.f.tempat = d.tempat || this.f.tempat;
                if (d.mulai) { this.f.mulai = d.mulai; this.f.selesai = d.selesai || ''; }
                const dipa = this.f.dasar.find(x => /DIPA/i.test(x)) || '';
                this.f.dasar = [dipa || @js($dipa), d.dasar].filter(Boolean);
            },
            jadwalkan() { clearTimeout(this.timer); this.timer = setTimeout(() => this.segarkan(), 450); },
            async segarkan() {
                const form = document.getElementById('st-form');
                if (!form) return;
                this.ctrl?.abort(); this.ctrl = new AbortController(); this.memuat = true;
                try {
                    const fd = new FormData(form); fd.delete('_method');
                    const r = await fetch(urlPratinjau, { method: 'POST', body: fd, signal: this.ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (r.ok) this.$refs.frame.srcdoc = await r.text();
                } catch (e) { /* dibatalkan / offline: abaikan */ }
                this.memuat = false;
            },
        };
    }
</script>