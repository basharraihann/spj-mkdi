<x-app-layout title="Profile">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profil Saya') }}
        </h2>
    </x-slot>

    {{-- Gaya khusus halaman Profil. Dibatasi lewat prefix .pf- supaya tidak memengaruhi halaman lain.
    Warna & bentuk mengikuti halaman User Manajemen (indigo, rounded-xl, kartu rounded-2xl). --}}
    <style>
        .pf-page {
            max-width: 80rem;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        @media (min-width: 640px) {
            .pf-page {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
        }

        @media (min-width: 1024px) {
            .pf-page {
                padding-left: 2rem;
                padding-right: 2rem;
            }
        }

        .pf-sub {
            font-size: .875rem;
            color: #6b7280;
            margin-bottom: 1.5rem;
        }

        .pf-grid {
            display: grid;
            gap: 1.5rem;
            grid-template-columns: minmax(0, 1fr);
        }

        @media (min-width: 1024px) {
            .pf-grid {
                grid-template-columns: 20rem minmax(0, 1fr);
                align-items: start;
            }
        }

        .pf-stack {
            display: grid;
            gap: 1.5rem;
            min-width: 0;
        }

        .pf-card {
            background: var(--ui-surface, #fff);
            border: 1px solid #f3f4f6;
            border-radius: 1rem;
            box-shadow: 0 1px 2px 0 rgb(0 0 0 / .05);
            padding: 1.5rem;
        }

        @media (min-width: 640px) {
            .pf-card {
                padding: 2rem;
            }
        }

        .pf-title {
            font-size: 1rem;
            font-weight: 600;
            color: #111827;
        }

        .pf-desc {
            font-size: .75rem;
            color: #6b7280;
            margin-top: .125rem;
        }

        .pf-body {
            margin-top: 1.25rem;
        }

        /* Ringkasan akun */
        .pf-who {
            display: flex;
            align-items: center;
            gap: .875rem;
        }

        .pf-avatar {
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 9999px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e0e7ff;
            color: #4338ca;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .pf-name {
            font-size: 1rem;
            font-weight: 600;
            color: #111827;
            overflow-wrap: anywhere;
        }

        .pf-mail {
            font-size: .875rem;
            color: #6b7280;
            overflow-wrap: anywhere;
        }

        .pf-meta {
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid #f3f4f6;
            display: grid;
            gap: 1rem;
        }

        .pf-meta dt {
            font-size: .75rem;
            color: #9ca3af;
        }

        .pf-meta dd {
            font-size: .875rem;
            color: #1f2937;
            margin-top: .125rem;
            overflow-wrap: anywhere;
        }

        .pf-badge {
            display: inline-block;
            font-size: .75rem;
            font-weight: 600;
            padding: .125rem .5rem;
            border-radius: .25rem;
        }

        .pf-badge--user {
            background: #d1fae5;
            color: #047857;
        }

        .pf-badge--tu {
            background: #e0f2fe;
            color: #0369a1;
        }

        .pf-badge--admin {
            background: #f3e8ff;
            color: #7e22ce;
        }

        .pf-badge--super {
            background: #ffe4e6;
            color: #be123c;
        }

        .pf-badge--tusekr {
            background: #cffafe;
            color: #0e7490;
        }

        .pf-badge--eselon {
            background: #fef3c7;
            color: #b45309;
        }

        /* Form */
        .pf-form {
            display: grid;
            gap: 1.25rem;
        }

        .pf-fields {
            display: grid;
            gap: 1.25rem;
            grid-template-columns: minmax(0, 1fr);
        }

        @media (min-width: 640px) {
            .pf-fields {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .pf-span {
            grid-column: 1 / -1;
        }

        @media (min-width: 640px) {
            .pf-half {
                grid-column: 1 / 2;
            }
        }

        .pf-label {
            display: block;
            font-size: .875rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: .25rem;
        }

        .pf-input {
            width: 100%;
            padding: .625rem 1rem;
            border-radius: .75rem;
            border: 1px solid #e5e7eb;
            background: #fff;
            font: inherit;
            font-size: .875rem;
            color: #111827;
            transition: border-color .15s, box-shadow .15s;
        }

        .pf-input::placeholder {
            color: #9ca3af;
        }

        .pf-input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgb(99 102 241 / .2);
        }

        .pf-input.is-error {
            border-color: #f43f5e;
        }

        .pf-error {
            font-size: .75rem;
            color: #f43f5e;
            margin-top: .25rem;
        }

        .pf-hint {
            font-size: .75rem;
            color: #9ca3af;
            margin-top: .25rem;
        }

        .pf-actions {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding-top: 1.25rem;
            border-top: 1px solid #f3f4f6;
        }

        .pf-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .625rem 1.5rem;
            border-radius: .75rem;
            border: 1px solid transparent;
            font: inherit;
            font-size: .875rem;
            font-weight: 500;
            cursor: pointer;
            transition: background .15s, box-shadow .15s;
        }

        .pf-btn:focus-visible {
            outline: 2px solid #6366f1;
            outline-offset: 2px;
        }

        .pf-btn--primary {
            background: #4f46e5;
            color: #fff;
            box-shadow: 0 1px 2px 0 rgb(0 0 0 / .05);
        }

        .pf-btn--primary:hover {
            background: #4338ca;
        }

        .pf-btn--ghost {
            background: #fff;
            color: #4b5563;
            border-color: #e5e7eb;
        }

        .pf-btn--ghost:hover {
            background: #f3f4f6;
        }

        .pf-saved {
            font-size: .875rem;
            color: #059669;
        }

        .pf-warn {
            font-size: .875rem;
            color: #1f2937;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: .75rem;
            padding: .75rem 1rem;
            margin-top: .5rem;
        }

        .pf-link {
            background: none;
            border: 0;
            padding: 0;
            font: inherit;
            color: #4f46e5;
            text-decoration: underline;
            cursor: pointer;
        }

        .pf-ok {
            font-size: .875rem;
            color: #059669;
            margin-top: .5rem;
        }

        /* Picker avatar */
        .pf-av-grid {
            display: grid;
            gap: .75rem;
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        @media (min-width: 640px) {
            .pf-av-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

        .pf-av-opt {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .375rem;
            padding: .625rem .25rem;
            border: 2px solid #e5e7eb;
            border-radius: .75rem;
            background: #fff;
            cursor: pointer;
            font-size: .75rem;
            color: #4b5563;
            transition: border-color .15s, background .15s;
        }

        .pf-av-opt:hover {
            border-color: #c7d2fe;
        }

        .pf-av-opt.is-active {
            border-color: #4f46e5;
            background: #eef2ff;
            color: #3730a3;
            font-weight: 600;
        }

        .pf-av-opt img {
            width: 3rem;
            height: 3rem;
            border-radius: 9999px;
        }
    </style>

    <div class="pf-page">
        <p class="pf-sub">Atur data akun dan email kamu di sini. Password cuma bisa diubah admin lewat User Manajemen.
        </p>

        <div class="pf-grid">
            {{-- Ringkasan akun --}}
            <aside class="pf-card">
                @php
                    $badge = match ($user->role) {
                        'super_admin' => 'pf-badge--super',
                        'admin' => 'pf-badge--admin',
                        'tu_sekretariat' => 'pf-badge--tusekr',
                        'tu_unit', 'tu' => 'pf-badge--tu',
                        'eselon2' => 'pf-badge--eselon',
                        default => 'pf-badge--user',
                    };
                @endphp
                <div class="pf-who">
                    <x-avatar :user="$user" class="h-14 w-14 text-xl" />
                    <div style="min-width:0">
                        <div class="pf-name">{{ $user->name }}</div>
                        <div class="pf-mail">{{ $user->email }}</div>
                    </div>
                </div>

                <dl class="pf-meta">
                    @if ($user->username)
                        <div>
                            <dt>Username</dt>
                            <dd>{{ $user->username }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Jabatan</dt>
                        <dd>
                            @if ($user->jabatanTampil())
                                {{ $user->jabatanTampil() }}
                            @else
                                <span style="color:#9ca3af">Belum tersambung ke data pegawai. Minta admin hubungkan lewat User Manajemen, ya.</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Hak akses</dt>
                        <dd><span class="pf-badge {{ $badge }}">{{ $user->roleLabel() }}</span></dd>
                    </div>
                    <div>
                        <dt>Unit</dt>
                        <dd>
                            @if ($user->unit)
                                {{ $user->unit->kode }}<br>
                                <span style="color:#6b7280">{{ $user->unit->nama }}</span>
                            @else
                                <span style="color:#9ca3af">Semua unit</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </aside>

            <div class="pf-stack">
                <section class="pf-card">
                    @include('profile.partials.update-profile-information-form')
                </section>

                {{-- Foto profil: pilih -> atur (geser + zoom, bingkai bulat) -> Simpan foto.
                     Yang diunggah hasil potongan 512x512 (PNG/JPG, maks. 2 MB), lalu divalidasi lagi di server. --}}
                @php
                    $errFoto = $errors->fotoProfil->first('foto');
                    // Foto tercatat di database tapi file-nya tidak ada di storage/app/public (mis. terhapus / folder dipindah)
                    $fotoHilang = $user->foto_profil && ! \Illuminate\Support\Facades\Storage::disk('public')->exists($user->foto_profil);
                @endphp
                <script>
                    window.editorFotoProfil = function (cfg) {
                        const V = 288;      // sisi area atur (px di layar)
                        const OUT = 512;    // sisi foto hasil (px)
                        return {
                            galat: cfg.galat || '',
                            fotoUrl: cfg.fotoUrl,
                            fotoRusak: '',
                            maksHasil: cfg.maks,
                            mengunggah: false,
                            // editor
                            src: null, img: null, png: false, nama: '',
                            zoom: 1, x: 0, y: 0, geser: null,
                            V: V,

                            // Cek apakah foto yang tersimpan benar-benar bisa dibuka browser. Kalau tidak, tampilkan alasannya.
                            cekFoto() {
                                if (!this.fotoUrl) return;
                                fetch(this.fotoUrl, { credentials: 'same-origin', cache: 'no-store' })
                                    .then(r => {
                                        if (!r.ok) {
                                            this.fotoRusak = r.status === 404
                                                ? 'Foto tercatat, tapi file-nya nggak ketemu di server. Unggah ulang fotonya, ya.'
                                                : 'Foto sudah tersimpan, tapi gagal dibuka (kode ' + r.status + ' dari ' + this.fotoUrl + '). Jalankan php artisan optimize:clear, lalu muat ulang halaman ini.';
                                        } else if (!(r.headers.get('content-type') || '').startsWith('image/')) {
                                            this.fotoRusak = 'Foto sudah tersimpan, tapi server mengirim ' + (r.headers.get('content-type') || 'data kosong') + ', bukan gambar. Coba unggah ulang.';
                                        }
                                    })
                                    .catch(e => { this.fotoRusak = 'Foto sudah tersimpan, tapi gagal dibuka: ' + e.message; });
                            },

                            pilih(e) {
                                const f = e.target.files[0];
                                e.target.value = '';
                                this.galat = '';
                                if (!f) return;
                                // Sebagian browser/Windows mengirim type kosong, jadi cek ekstensinya juga
                                const cocok = ['image/png', 'image/jpeg'].includes(f.type) || /\.(png|jpe?g)$/i.test(f.name);
                                if (!cocok) {
                                    this.galat = 'Formatnya belum cocok. Pakai file PNG atau JPG, ya.';
                                    return;
                                }
                                // File asli boleh besar (foto HP), karena nanti dipotong & dikecilkan dulu sebelum diunggah
                                if (f.size > 20 * 1048576) {
                                    this.galat = 'Fotonya kebesaran banget (' + (f.size / 1048576).toFixed(1) + ' MB). Pakai foto di bawah 20 MB, ya.';
                                    return;
                                }
                                const url = URL.createObjectURL(f);
                                const img = new Image();
                                img.onload = () => {
                                    this.img = img; this.src = url; this.nama = f.name;
                                    this.png = f.type === 'image/png' || /\.png$/i.test(f.name);
                                    this.zoom = 1; this.x = 0; this.y = 0;
                                };
                                img.onerror = () => { this.galat = 'Fotonya nggak bisa dibuka. Coba file PNG/JPG lain, ya.'; URL.revokeObjectURL(url); };
                                img.src = url;
                            },

                            // Ukuran gambar di area atur: minimal menutupi kotak, dikali zoom
                            get skala() { return this.img ? Math.max(V / this.img.naturalWidth, V / this.img.naturalHeight) * this.zoom : 1; },
                            get lebar() { return this.img ? this.img.naturalWidth * this.skala : V; },
                            get tinggi() { return this.img ? this.img.naturalHeight * this.skala : V; },
                            batasi() {
                                const bx = Math.max(0, (this.lebar - V) / 2), by = Math.max(0, (this.tinggi - V) / 2);
                                this.x = Math.min(bx, Math.max(-bx, this.x));
                                this.y = Math.min(by, Math.max(-by, this.y));
                            },
                            gayaGambar() {
                                return `width:${this.lebar}px;height:${this.tinggi}px;max-width:none;left:${V / 2 + this.x - this.lebar / 2}px;top:${V / 2 + this.y - this.tinggi / 2}px;`;
                            },
                            mulaiGeser(e) {
                                this.geser = { px: e.clientX, py: e.clientY, x: this.x, y: this.y };
                                e.target.setPointerCapture && e.target.setPointerCapture(e.pointerId);
                            },
                            gerak(e) {
                                if (!this.geser) return;
                                this.x = this.geser.x + (e.clientX - this.geser.px);
                                this.y = this.geser.y + (e.clientY - this.geser.py);
                                this.batasi();
                            },
                            ubahZoom(z) {
                                this.zoom = Math.min(4, Math.max(1, Number(z)));
                                this.batasi();
                            },
                            batal() {
                                if (this.src) URL.revokeObjectURL(this.src);
                                this.src = null; this.img = null; this.nama = '';
                            },

                            simpan() {
                                if (!this.img || this.mengunggah) return;
                                const r = OUT / V;
                                const c = document.createElement('canvas');
                                c.width = OUT; c.height = OUT;
                                const ctx = c.getContext('2d');
                                ctx.imageSmoothingQuality = 'high';
                                if (!this.png) { ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, OUT, OUT); }
                                ctx.drawImage(this.img,
                                    (V / 2 + this.x - this.lebar / 2) * r, (V / 2 + this.y - this.tinggi / 2) * r,
                                    this.lebar * r, this.tinggi * r);
                                const tipe = this.png ? 'image/png' : 'image/jpeg';
                                c.toBlob(blob => {
                                    if (!blob) { this.galat = 'Fotonya gagal diproses di browser. Coba ulangi, ya.'; return; }
                                    if (blob.size > this.maksHasil) {
                                        this.galat = 'Hasil fotonya masih di atas 2 MB. Coba pakai foto JPG, ya.';
                                        return;
                                    }
                                    const namaFile = (this.nama.replace(/\.[^.]+$/, '') || 'foto') + (this.png ? '.png' : '.jpg');
                                    const dt = new DataTransfer();
                                    dt.items.add(new File([blob], namaFile, { type: tipe }));
                                    this.$refs.inputKirim.files = dt.files;
                                    this.mengunggah = true;
                                    this.$refs.formFoto.submit();
                                }, tipe, 0.9);
                            },
                        };
                    };
                </script>
                <section class="pf-card" x-init="cekFoto()" x-data="editorFotoProfil({
                        galat: @js($errFoto ?: ''),
                        fotoUrl: @js($fotoHilang ? null : $user->profile_photo_url),
                        maks: {{ \App\Http\Controllers\ProfileController::FOTO_MAKS_KB * 1024 }},
                    })">
                    <header>
                        <h3 class="pf-title">Foto Profil</h3>
                        <p class="pf-desc">Pasang foto biar teman sekantor gampang ngenalin kamu. Fotonya muncul di sidebar dan di disposisi.</p>
                    </header>

                    {{-- Form kirim: diisi otomatis dengan hasil potongan saat klik Simpan foto --}}
                    <form x-ref="formFoto" method="POST" action="{{ route('profile.foto') }}" enctype="multipart/form-data" class="hidden">
                        @csrf
                        <input type="file" name="foto" x-ref="inputKirim">
                    </form>

                    {{-- Tampilan biasa --}}
                    <div x-show="!src" class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-center">
                        <x-avatar :user="$user" class="h-24 w-24 text-2xl ring-4 ring-slate-50" />

                        <div class="min-w-0 flex-1 space-y-3">
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                                <svg class="h-4 w-4 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Zm10.5-11.25h.008v.008h-.008V9.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                </svg>
                                <span>{{ $user->foto_profil ? 'Ganti foto' : 'Pilih foto' }}</span>
                                <input type="file" accept="image/png,image/jpeg,.png,.jpg,.jpeg" class="sr-only" @change="pilih($event)">
                            </label>

                            <p class="text-xs text-slate-500">PNG atau JPG. Habis dipilih, kamu bisa geser dan zoom dulu sebelum disimpan. Hasilnya maksimal 2 MB.</p>
                            @if ($fotoHilang)
                                <p class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-700">
                                    Foto kamu tercatat, tapi file-nya nggak ketemu di folder storage/app/public/{{ $user->foto_profil }}. Coba unggah ulang, ya.
                                </p>
                            @endif
                            <p x-show="fotoRusak" x-cloak x-text="fotoRusak" class="rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-600"></p>
                            <p x-show="galat" x-cloak x-text="galat" class="rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-600"></p>

                            @if ($user->foto_profil)
                                <form id="hapus-foto-profil" method="POST" action="{{ route('profile.foto.hapus') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="confirmDelete('hapus-foto-profil', 'foto profil kamu')"
                                        class="text-xs font-medium text-red-600 hover:underline">Hapus foto, balik ke avatar</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Editor: geser + zoom di dalam bingkai bulat --}}
                    <div x-show="src" x-cloak class="mt-5 flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                        <div class="relative flex-none select-none overflow-hidden rounded-2xl bg-slate-900"
                            :style="`width:${V}px;height:${V}px;touch-action:none;cursor:${geser ? 'grabbing' : 'grab'}`"
                            @pointerdown.prevent="mulaiGeser($event)" @pointermove="gerak($event)"
                            @pointerup="geser = null" @pointercancel="geser = null"
                            @wheel.prevent="ubahZoom(zoom - $event.deltaY * 0.002)">
                            <img :src="src" alt="Foto yang sedang diatur" draggable="false" class="pointer-events-none absolute" :style="gayaGambar()">
                            {{-- Bingkai bulat: bagian luar lingkaran digelapkan --}}
                            <div class="pointer-events-none absolute inset-0 rounded-full border-2 border-white"
                                style="box-shadow: 0 0 0 9999px rgba(15, 23, 42, .55);"></div>
                        </div>

                        <div class="w-full min-w-0 flex-1 space-y-4 sm:w-auto">
                            <div>
                                <p class="text-sm font-medium text-slate-800">Atur fotonya dulu, yuk</p>
                                <p class="text-xs text-slate-500">Geser fotonya biar wajahmu pas di tengah lingkaran, lalu atur zoom-nya.</p>
                            </div>

                            <label class="block">
                                <span class="mb-1 flex items-center justify-between text-xs text-slate-500">
                                    <span>Zoom</span>
                                    <span x-text="Math.round(zoom * 100) + '%'"></span>
                                </span>
                                <input type="range" min="1" max="4" step="0.01" :value="zoom" @input="ubahZoom($event.target.value)"
                                    class="w-full" style="accent-color:#1d4ed8">
                            </label>

                            <p x-show="galat" x-cloak x-text="galat" class="rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-600"></p>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="simpan()" :disabled="mengunggah"
                                    class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-800 disabled:opacity-60">
                                    <span x-text="mengunggah ? 'Lagi disimpan...' : 'Simpan foto'">Simpan foto</span>
                                </button>
                                <button type="button" @click="batal()" :disabled="mengunggah"
                                    class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                                    Batal
                                </button>
                                <label class="cursor-pointer text-xs font-medium text-blue-700 hover:underline">
                                    Pilih foto lain
                                    <input type="file" accept="image/png,image/jpeg,.png,.jpg,.jpeg" class="sr-only" @change="pilih($event)">
                                </label>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Pilih avatar (DiceBear) --}}
                <section class="pf-card" x-data="{
                        style: @js($user->avatar_style ?: 'initials'),
                        seed: @js($user->avatar_seed ?: ($user->username ?: $user->name)),
                        base: @js($user->username ?: $user->name),
                        styles: @js(\App\Models\User::AVATAR_STYLES),
                        url(s) {
                            const p = new URLSearchParams({
                                seed: s === 'initials' ? this.base : this.seed,
                                backgroundColor: 'e0e7ff',
                                radius: 50
                            });
                            if (s === 'initials') p.set('textColor', '4f46e5');
                            return 'https://api.dicebear.com/9.x/' + s + '/svg?' + p;
                        },
                        shuffle() { this.seed = Math.random().toString(36).slice(2, 10); }
                    }">
                    <header>
                        <h3 class="pf-title">Avatar</h3>
                        <p class="pf-desc">Pilih gaya avatar favoritmu. Tombol Acak bakal ganti karakternya.
                            @if ($user->foto_profil)
                                Selama foto profil masih terpasang, yang tampil tetap fotonya.
                            @endif
                        </p>
                    </header>

                    <form method="POST" action="{{ route('profile.avatar') }}" class="pf-body pf-form">
                        @csrf
                        @method('PATCH')

                        <input type="hidden" name="avatar_style" :value="style">
                        <input type="hidden" name="avatar_seed" :value="style === 'initials' ? '' : seed">

                        <div class="pf-av-grid">
                            <template x-for="(label, key) in styles" :key="key">
                                <button type="button" class="pf-av-opt" :class="style === key ? 'is-active' : ''"
                                    @click="style = key">
                                    <img :src="url(key)" :alt="label" loading="lazy">
                                    <span x-text="label"></span>
                                </button>
                            </template>
                        </div>

                        @error('avatar_style')
                            <p class="pf-error">{{ $message }}</p>
                        @enderror
                        @error('avatar_seed')
                            <p class="pf-error">{{ $message }}</p>
                        @enderror

                        <div class="pf-actions">
                            <button type="submit" class="pf-btn pf-btn--primary">Simpan Avatar</button>
                            <button type="button" class="pf-btn pf-btn--ghost" x-show="style !== 'initials'" x-cloak
                                @click="shuffle()">Acak</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>