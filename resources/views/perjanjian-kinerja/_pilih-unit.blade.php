{{--
Pilihan Unit Kerja (combobox): bisa dicari, dikelompokkan, dan bisa dipakai dengan keyboard.
Dipasang di dalam form PK (_form.blade.php), jadi memakai state & method milik pkForm:
    unitId      -> unit terpilih (string)
    pilihUnit() -> mengisi Pihak Pertama, Pihak Kedua, dan IKU otomatis
Variabel: $unitGrup = [['label' => 'Nama grup', 'items' => [['id', 'kode', 'nama'], ...]], ...]
--}}
@once
    <style>
        .pk-unit-cap { display: block; font-size: .75rem; font-weight: 600; color: #4b5563; margin-bottom: .3rem; }
        .pk-unit-wrap { position: relative; }

        /* Tombol pemicu */
        .pk-unit-picu { width: 100%; display: flex; align-items: center; gap: .6rem; text-align: left; min-height: 2.9rem; padding: .45rem 3.6rem .45rem .7rem; border: 1px solid #e5e7eb; border-radius: .6rem; background: #fff; color: #111827; font-size: .85rem; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        .pk-unit-picu:hover { border-color: #cbd5e1; }
        .pk-unit-picu:focus-visible,
        .pk-unit-wrap.is-buka .pk-unit-picu { outline: none; border-color: #60a5fa; box-shadow: 0 0 0 1px #60a5fa; }
        .pk-unit-nilai { display: flex; align-items: center; gap: .6rem; min-width: 0; }
        .pk-unit-teks { display: flex; flex-direction: column; min-width: 0; line-height: 1.25; }
        .pk-unit-nama { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pk-unit-grup { font-size: .7rem; color: #9ca3af; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pk-unit-kosong { color: #9ca3af; }
        .pk-unit-kode { flex: none; min-width: 2.6rem; text-align: center; white-space: nowrap; padding: .15rem .45rem; border-radius: .45rem; background: #eff6ff; color: #1d4ed8; font-size: .72rem; font-weight: 700; }

        .pk-unit-chev { position: absolute; right: .8rem; top: 50%; width: 1rem; height: 1rem; margin-top: -.5rem; color: #94a3b8; pointer-events: none; transition: transform .15s; }
        .pk-unit-wrap.is-buka .pk-unit-chev { transform: rotate(180deg); }
        .pk-unit-hapus { position: absolute; right: 2.2rem; top: 50%; width: 1.6rem; height: 1.6rem; margin-top: -.8rem; border: 0; border-radius: .45rem; background: transparent; color: #94a3b8; font-size: .8rem; line-height: 1; cursor: pointer; }
        .pk-unit-hapus:hover { background: #f1f5f9; color: #0f172a; }

        /* Panel */
        .pk-unit-panel { position: absolute; z-index: 30; left: 0; right: 0; top: calc(100% + .35rem); background: #fff; border: 1px solid #e5e7eb; border-radius: .8rem; box-shadow: 0 12px 32px rgba(15, 23, 42, .14); overflow: hidden; }
        .pk-unit-cari { position: relative; padding: .55rem; border-bottom: 1px solid #f1f5f9; }
        .pk-unit-cari svg { position: absolute; left: 1.15rem; top: 50%; width: 1rem; height: 1rem; margin-top: -.5rem; color: #94a3b8; pointer-events: none; }
        .pk-unit-cari input { width: 100%; border: 1px solid #e5e7eb; border-radius: .55rem; padding: .5rem .7rem .5rem 2.1rem; font-size: .85rem; color: #111827; background: #f8fafc; outline: none; transition: border-color .15s, box-shadow .15s, background .15s; }
        .pk-unit-cari input:focus { background: #fff; border-color: #60a5fa; box-shadow: 0 0 0 1px #60a5fa; }

        .pk-unit-daftar { max-height: 18rem; overflow-y: auto; overscroll-behavior: contain; padding: 0 .3rem .3rem; }
        .pk-unit-gh { position: sticky; top: 0; z-index: 1; background: #fff; padding: .55rem .55rem .25rem; font-size: .72rem; font-weight: 600; color: #64748b; }
        .pk-unit-opsi { display: flex; align-items: center; gap: .6rem; padding: .45rem .55rem; border-radius: .55rem; font-size: .83rem; color: #374151; cursor: pointer; }
        .pk-unit-opsi .pk-unit-nama { flex: 1 1 auto; white-space: normal; }
        .pk-unit-opsi svg { flex: none; width: 1rem; height: 1rem; color: #2563eb; }
        .pk-unit-opsi.is-aktif { background: #f1f5f9; }
        .pk-unit-opsi.is-pilih { background: #eff6ff; color: #1e3a8a; font-weight: 600; }
        .pk-unit-opsi.is-pilih.is-aktif { background: #dbeafe; }
        .pk-unit-opsi mark { background: #fef08a; color: inherit; border-radius: .2rem; padding: 0 .05rem; }
        .pk-unit-tidak { padding: 1.2rem .8rem; text-align: center; font-size: .8rem; color: #9ca3af; }
        .pk-unit-kaki { display: flex; justify-content: space-between; gap: .5rem; padding: .4rem .75rem; border-top: 1px solid #f1f5f9; background: #f8fafc; font-size: .7rem; color: #94a3b8; }

        @media (max-width: 639px) {
            .pk-unit-kaki span:last-child { display: none; }
            .pk-unit-daftar { max-height: 14rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .pk-unit-picu, .pk-unit-chev, .pk-unit-cari input { transition: none; }
        }
    </style>

    <script>
        // Komponen Alpine pilihan unit. Dipasang di dalam scope pkForm, jadi unitId & pilihUnit()
        // dipakai langsung dari markup (bukan dari method di bawah).
        window.pkUnitPicker = function (grup) {
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            return {
                grup: grup || [],
                buka: false,
                cari: '',
                sor: 0,

                // Hasil saring, tiap item membawa nomor urut global (idx) untuk navigasi keyboard
                get hasil() {
                    const kata = this.cari.toLowerCase().split(/\s+/).filter(Boolean);
                    let n = 0;
                    return this.grup
                        .map((g) => ({
                            label: g.label,
                            items: g.items
                                .filter((u) => {
                                    const h = (u.kode + ' ' + u.nama).toLowerCase();
                                    return kata.every((w) => h.includes(w));
                                })
                                .map((u) => ({ ...u, idx: n++ })),
                        }))
                        .filter((g) => g.items.length);
                },
                get rata() { return this.hasil.flatMap((g) => g.items); },
                get jumlah() { return this.rata.length; },

                item(id) {
                    for (const g of this.grup) {
                        const u = g.items.find((x) => x.id === String(id));
                        if (u) return { ...u, grup: g.label };
                    }
                    return null;
                },
                aktif() { return this.rata[this.sor] || null; },

                bukaPanel(id) {
                    this.cari = '';
                    this.buka = true;
                    const i = this.rata.findIndex((u) => u.id === String(id));
                    this.sor = i > -1 ? i : 0;
                    this.$nextTick(() => {
                        if (this.$refs.cari) this.$refs.cari.focus();
                        this.gulir();
                    });
                },
                tutup(fokus = true) {
                    this.buka = false;
                    if (fokus) this.$nextTick(() => { if (this.$refs.picu) this.$refs.picu.focus(); });
                },
                gerak(arah) {
                    if (!this.jumlah) return;
                    this.sor = (this.sor + arah + this.jumlah) % this.jumlah;
                    this.$nextTick(() => this.gulir());
                },
                gulir() {
                    const el = this.$refs.daftar && this.$refs.daftar.querySelector('[data-idx="' + this.sor + '"]');
                    if (el) el.scrollIntoView({ block: 'nearest' });
                },

                // Tandai kata yang cocok dengan pencarian (teks di-escape dulu)
                sorot(teks) {
                    const kata = this.cari.trim().split(/\s+/).filter(Boolean);
                    if (!kata.length) return esc(teks);
                    const re = new RegExp('(' + kata.map((w) => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|') + ')', 'gi');
                    return String(teks ?? '').split(re).map((p, i) => (i % 2 ? '<mark>' + esc(p) + '</mark>' : esc(p))).join('');
                },
            };
        };
    </script>
@endonce

<div x-data="pkUnitPicker(@js($unitGrup))" @keydown.escape="if (buka) { tutup() }"
    @click.outside="if (buka) { tutup(false) }">
    <span class="pk-unit-cap" id="pk-unit-label">Unit kerja</span>

    <div class="pk-unit-wrap" :class="{ 'is-buka': buka }">
        {{-- Pemicu --}}
        <button type="button" x-ref="picu" class="pk-unit-picu" role="combobox" aria-haspopup="listbox"
            aria-controls="pk-unit-list" aria-labelledby="pk-unit-label" :aria-expanded="buka"
            @click="buka ? tutup() : bukaPanel(unitId)"
            @keydown.arrow-down.prevent="buka ? gerak(1) : bukaPanel(unitId)">
            <template x-if="item(unitId)">
                <span class="pk-unit-nilai">
                    <span class="pk-unit-kode" x-text="item(unitId).kode"></span>
                    <span class="pk-unit-teks">
                        <span class="pk-unit-nama" x-text="item(unitId).nama"></span>
                        <span class="pk-unit-grup" x-text="item(unitId).grup"></span>
                    </span>
                </span>
            </template>
            <template x-if="!item(unitId)">
                <span class="pk-unit-kosong">Pilih unit kerja</span>
            </template>
        </button>

        <button type="button" class="pk-unit-hapus" x-show="unitId" x-cloak title="Kosongkan unit"
            aria-label="Kosongkan unit" @click.stop="pilihUnit(''); if (buka) { tutup() }">✕</button>

        <svg class="pk-unit-chev" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 8l5 5 5-5" />
        </svg>

        {{-- Panel --}}
        <div class="pk-unit-panel" x-show="buka" x-cloak x-transition.opacity.duration.120ms>
            <div class="pk-unit-cari">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    aria-hidden="true">
                    <circle cx="9" cy="9" r="5.5" />
                    <path d="M13.5 13.5L17 17" />
                </svg>
                <input type="text" x-ref="cari" x-model="cari" @input="sor = 0" autocomplete="off"
                    placeholder="Cari kode atau nama unit" aria-label="Cari unit"
                    @keydown.arrow-down.prevent="gerak(1)" @keydown.arrow-up.prevent="gerak(-1)"
                    @keydown.enter.prevent="if (aktif()) { pilihUnit(aktif().id); tutup(); }"
                    @keydown.tab="tutup(false)">
            </div>

            <div class="pk-unit-daftar" id="pk-unit-list" role="listbox" x-ref="daftar">
                <template x-for="g in hasil" :key="g.label">
                    <div role="group" :aria-label="g.label">
                        <div class="pk-unit-gh" x-text="g.label"></div>
                        <template x-for="u in g.items" :key="u.id">
                            <div role="option" class="pk-unit-opsi" :data-idx="u.idx"
                                :aria-selected="String(unitId) === u.id"
                                :class="{ 'is-aktif': u.idx === sor, 'is-pilih': String(unitId) === u.id }"
                                @mouseenter="sor = u.idx" @click="pilihUnit(u.id); tutup()">
                                <span class="pk-unit-kode" x-html="sorot(u.kode)"></span>
                                <span class="pk-unit-nama" x-html="sorot(u.nama)"></span>
                                <svg x-show="String(unitId) === u.id" viewBox="0 0 20 20" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4.5 10.5l3.5 3.5 7.5-8" />
                                </svg>
                            </div>
                        </template>
                    </div>
                </template>

                <p class="pk-unit-tidak" x-show="!jumlah" x-cloak>
                    Tidak ada unit yang cocok dengan “<span x-text="cari"></span>”.
                </p>
            </div>

            <div class="pk-unit-kaki">
                <span x-text="jumlah + ' unit'"></span>
                <span>↑ ↓ pilih · Enter konfirmasi · Esc tutup</span>
            </div>
        </div>
    </div>
</div>
