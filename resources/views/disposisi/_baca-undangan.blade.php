{{--
    Upload undangan -> AI membaca -> form disposisi terisi otomatis.
    Hanya mode input. File tidak disimpan, hanya dibaca. Semua isian tetap bisa diubah sebelum disimpan.
    Kolom yang sudah kamu ketik sendiri tidak ditimpa.
--}}
<section x-data="bacaUndangan(@js(route('disposisi.baca-undangan')))"
    class="rounded-2xl border border-slate-200 bg-white" aria-labelledby="judul-baca-undangan"
    @dragover.prevent="seret = true" @dragleave.prevent="seret = false" @drop.prevent="seret = false; jatuhkan($event)">
    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
        <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-blue-50 text-blue-600" aria-hidden="true">
            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.94 14.06 4 20M14 4l.9 2.6a2 2 0 0 0 1.5 1.5L19 9l-2.6.9a2 2 0 0 0-1.5 1.5L14 14l-.9-2.6a2 2 0 0 0-1.5-1.5L9 9l2.6-.9a2 2 0 0 0 1.5-1.5z"/><path d="M5 3v4M3 5h4M19 15v4M17 17h4"/></svg>
        </span>

        <div class="min-w-0 flex-1">
            <h3 id="judul-baca-undangan" class="text-base font-semibold text-slate-900">Ada undangannya? Biar AI yang isi</h3>

            {{-- Siap upload --}}
            <p x-show="status === 'siap'" class="mt-0.5 text-sm text-slate-500">
                Upload surat atau undangannya, nanti nomor, asal, perihal, tanggal, jam, tempat, sampai link Zoom keisi sendiri.
                Kamu tinggal cek lagi sebelum simpan.
            </p>

            {{-- Sedang dibaca --}}
            <p x-show="status === 'baca'" x-cloak class="mt-0.5 flex items-center gap-2 text-sm text-blue-700" role="status">
                <svg class="h-4 w-4 flex-none animate-spin" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 3a9 9 0 1 0 9 9" /></svg>
                <span>Lagi dibaca AI: <b class="font-medium" x-text="namaFile"></b>. Biasanya 10-30 detik, tunggu bentar ya.</span>
            </p>

            {{-- Berhasil --}}
            <div x-show="status === 'beres'" x-cloak class="mt-0.5 text-sm" role="status">
                <p class="text-emerald-700">
                    <b class="font-semibold">Sip, <span x-text="terisi.length"></span> kolom keisi</b> dari <span class="font-medium" x-text="namaFile"></span>.
                    Cek lagi ya, AI juga bisa salah baca.
                </p>
                <p x-show="dilewati.length" class="mt-1 text-xs text-slate-500">
                    Nggak ditimpa karena sudah kamu isi: <span x-text="dilewati.join(', ')"></span>.
                </p>
            </div>

            {{-- Gagal --}}
            <p x-show="status === 'gagal'" x-cloak class="mt-0.5 text-sm text-amber-700" role="alert">
                <span x-text="galat"></span>
                <span class="text-slate-500">Form di bawah tetap bisa diisi manual kok.</span>
            </p>

            <p class="mt-1.5 text-xs text-slate-400">PDF, JPG, atau PNG, maks. 10 MB. File cuma dibaca buat ngisi form, nggak disimpan.</p>
        </div>

        <div class="flex-none">
            <input x-ref="file" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="sr-only"
                id="file-undangan" @change="pilih($event.target.files[0])">
            <label for="file-undangan"
                :class="{ 'pointer-events-none opacity-60': status === 'baca', 'border-blue-500 ring-4 ring-blue-100': seret }"
                class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-blue-300 bg-blue-50/60 px-4 py-2.5 text-sm font-medium text-blue-700 transition hover:border-blue-400 hover:bg-blue-50 sm:w-auto">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                <span x-text="status === 'beres' || status === 'gagal' ? 'Upload file lain' : 'Upload undangan'"></span>
            </label>
            <p class="mt-1.5 hidden text-center text-xs text-slate-400 sm:block">atau seret file ke sini</p>
        </div>
    </div>
</section>

<script>
    // Komponen Alpine untuk kartu "Biar AI yang isi". Didaftarkan global supaya bisa dipakai x-data di atas.
    window.bacaUndangan = function (url) {
        var LABEL = {
            jenis: 'Jenis dokumen', nomor_surat: 'Nomor surat', asal_surat: 'Asal surat', tanggal_surat: 'Tanggal surat',
            lampiran: 'Lampiran', sifat: 'Sifat surat', perihal: 'Perihal', isi_ringkas: 'Isi surat',
            tanggal_kegiatan: 'Tanggal kegiatan', tanggal_selesai: 'Sampai tanggal', tempat: 'Tempat',
            waktu_selesai: 'Jam selesai', waktu_mulai: 'Jam mulai', link_daring: 'Link daring', batas_waktu: 'Batas waktu',
        };
        // Nilai bawaan form yang dianggap "belum diisi"
        var BAWAAN = { jenis: 'surat_masuk', sifat: 'biasa' };
        var BADGE = 'ai-badge ml-1.5 inline-flex items-center rounded-full bg-blue-50 px-1.5 py-0.5 align-middle text-[11px] font-medium text-blue-700';

        return {
            status: 'siap', namaFile: '', galat: '', seret: false,
            terisi: [], dilewati: [],
            dariAi: {}, // nilai terakhir yang diisi AI, supaya upload ulang boleh menimpanya

            jatuhkan(e) {
                var f = e.dataTransfer && e.dataTransfer.files[0];
                if (f) this.pilih(f);
            },

            async pilih(f) {
                if (!f || this.status === 'baca') return;
                this.$refs.file.value = '';
                this.namaFile = f.name;

                if (!/\.(pdf|jpe?g|png)$/i.test(f.name)) return this.gagal('Format ini belum bisa dibaca. Pakai PDF, JPG, atau PNG, ya.');
                if (f.size > 10 * 1024 * 1024) return this.gagal('File-nya kegedean. Maksimal 10 MB, ya.');

                this.status = 'baca';
                var data = new FormData();
                data.append('file', f);
                var henti = new AbortController();
                var waktu = setTimeout(function () { henti.abort(); }, 150000);

                try {
                    var res = await fetch(url, {
                        method: 'POST', body: data, signal: henti.signal, credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()), 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    var json = await res.json().catch(function () { return {}; });

                    if (res.ok && json.isian) return this.isi(json.isian);
                    if (res.status === 429) return this.gagal('Kebanyakan coba nih. Tunggu semenit, terus upload lagi ya.');
                    if (res.status === 419) return this.gagal('Sesi kamu sudah habis. Muat ulang halaman dulu, ya.');
                    var pesan = json.galat || (json.errors && json.errors.file && json.errors.file[0]);
                    this.gagal(pesan || 'Surat ini belum bisa dibaca AI.');
                } catch (e) {
                    this.gagal(e.name === 'AbortError'
                        ? 'AI-nya kelamaan mikir. Coba lagi sebentar, ya.'
                        : 'Koneksi lagi bermasalah. Cek internet kamu, terus coba lagi.');
                } finally {
                    clearTimeout(waktu);
                }
            },

            gagal(pesan) {
                this.galat = pesan;
                this.status = 'gagal';
            },

            isi(isian) {
                var self = this;
                this.terisi = [];
                this.dilewati = [];
                document.querySelectorAll('.ai-badge').forEach(function (b) { b.remove(); });

                // tanggal_kegiatan diisi dulu supaya batas min "Sampai tanggal" ikut benar
                var urutan = Object.keys(LABEL).filter(function (k) { return k in isian; });
                urutan.forEach(function (kolom) {
                    var nilai = String(isian[kolom]);
                    var sekarang = self.nilaiSekarang(kolom);
                    var kosong = sekarang === '' || sekarang === BAWAAN[kolom] || sekarang === self.dariAi[kolom];

                    if (sekarang === nilai) {
                        self.dariAi[kolom] = nilai;
                        self.terisi.push(LABEL[kolom]);
                        self.tandai(kolom);
                        return;
                    }
                    if (!kosong) {
                        self.dilewati.push(LABEL[kolom]);
                        return;
                    }
                    if (self.setNilai(kolom, nilai)) {
                        self.dariAi[kolom] = nilai;
                        self.terisi.push(LABEL[kolom]);
                        self.tandai(kolom);
                    }
                });

                if (!this.terisi.length && !this.dilewati.length) return this.gagal('AI belum nemu data yang bisa diisi dari file ini.');
                this.status = 'beres';
            },

            nilaiSekarang(kolom) {
                if (kolom === 'jenis') {
                    var r = document.querySelector('input[name="jenis"]:checked');
                    return r ? r.value : '';
                }
                var el = document.getElementById(kolom);
                return el ? String(el.value || '') : '';
            },

            setNilai(kolom, nilai) {
                if (kolom === 'jenis') {
                    var radio = document.querySelector('input[name="jenis"][value="' + nilai + '"]');
                    if (!radio) return false;
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                    return true;
                }

                var el = document.getElementById(kolom);
                if (!el) return false;

                // Jam di luar kelipatan 15 menit (mis. 09.10): tambahkan opsinya
                if (el.tagName === 'SELECT' && !Array.from(el.options).some(function (o) { return o.value === nilai; })) {
                    if (!/^\d{2}:\d{2}$/.test(nilai)) return false;
                    var opsi = new Option(nilai.replace(':', '.'), nilai);
                    var setelah = Array.from(el.options).find(function (o) { return o.value > nilai; });
                    el.add(opsi, setelah || null);
                }

                el.value = nilai;
                if (kolom === 'tanggal_kegiatan') {
                    var sampai = document.getElementById('tanggal_selesai');
                    if (sampai) sampai.min = nilai;
                }
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
                return true;
            },

            // Badge kecil "diisi AI" di samping label kolomnya; hilang kalau kolomnya kamu ubah sendiri
            tandai(kolom) {
                var label = kolom === 'jenis'
                    ? document.querySelector('input[name="jenis"]')?.closest('fieldset')?.querySelector('legend')
                    : document.querySelector('label[for="' + kolom + '"]:not(.sr-only)');
                if (!label) {
                    // Jam mulai/selesai: labelnya tersembunyi, pakai judul "Waktu (WIB)"
                    var el = document.getElementById(kolom);
                    label = el && el.closest('div.grid')?.parentElement?.querySelector(':scope > span');
                }
                if (!label || label.querySelector('.ai-badge')) return;

                var badge = document.createElement('span');
                badge.className = BADGE;
                badge.textContent = 'diisi AI';
                label.appendChild(badge);

                // Hilang begitu nilainya beda dari isian AI (diubah lewat ketik, pemilih tanggal, atau daftar pilihan)
                var self = this;
                var target = kolom === 'jenis' ? label.closest('fieldset') : document.getElementById(kolom);
                var cek = function () {
                    if (self.nilaiSekarang(kolom) === self.dariAi[kolom]) return;
                    badge.remove();
                    delete self.dariAi[kolom];
                    target.removeEventListener('input', cek);
                    target.removeEventListener('change', cek);
                };
                if (target) {
                    target.addEventListener('input', cek);
                    target.addEventListener('change', cek);
                }
            },
        };
    };
</script>
