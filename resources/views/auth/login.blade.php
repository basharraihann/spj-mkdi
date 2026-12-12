<x-guest-layout title="Login" :split="true">

    <h2 class="city-card-title">Login</h2>
    <p class="city-card-sub">Masuk pakai username dan password kamu, ya</p>

    {{-- Session Status --}}
    @if (session('status'))
        <div class="city-status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate x-data="{ kirim: false }"
        @submit="if (!cekIsian($el)) { $event.preventDefault(); return; } kirim = true">
        @csrf

        {{-- Username --}}
        <div class="city-field">
            <label for="username">Username</label>
            <div class="field-wrap">
                <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
                <input id="username" type="text" name="username" value="{{ old('username') }}"
                    placeholder="Masukkan username" required data-kosong="Username belum diisi." autocomplete="username"
                    @class(['is-galat' => $errors->has('username')])
                    @if (!$errors->any() || $errors->has('username')) autofocus @endif
                    @error('username') aria-invalid="true" aria-describedby="galat-username" @enderror />
            </div>
            @error('username')
                <div class="city-error" id="galat-username" role="alert">{{ $message }}</div>
            @enderror
        </div>

        {{-- Password --}}
        <div class="city-field" x-data="{ show: false }">
            <label for="password">Password</label>
            <div class="field-wrap">
                <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
                <input id="password" x-bind:type="show ? 'text' : 'password'" type="password" name="password"
                    placeholder="Masukkan password" required data-kosong="Password belum diisi." autocomplete="current-password"
                    @class(['is-galat' => $errors->has('password')])
                    @if ($errors->has('password')) autofocus @endif
                    @error('password') aria-invalid="true" aria-describedby="galat-password" @enderror />
                <button type="button" class="eye-btn" @click="show = !show"
                    x-bind:aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                    <svg x-show="!show" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg x-show="show" x-cloak class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            @error('password')
                <div class="city-error" id="galat-password" role="alert">{{ $message }}</div>
            @enderror
        </div>

        {{-- Tahun anggaran: pilihan berbentuk segmen. Isi aplikasi mengikuti tahun ini (bisa diganti lagi dari menu). --}}
        @php
            $tahunKini = (int) now()->year;
            $tahunPilih = (int) old('tahun_anggaran', $tahunKini);
            $daftarTahun = collect(\App\Support\TahunAnggaran::pilihan())->sort()->values();
        @endphp
        <div class="city-field">
            <label for="tahun_anggaran">Tahun Anggaran</label>
            <div class="field-wrap">
                <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
                <select id="tahun_anggaran" name="tahun_anggaran" class="ta-select">
                    @foreach ($daftarTahun->reverse() as $th)
                        <option value="{{ $th }}" @selected($th === $tahunPilih)>TA {{ $th }}{{ $th === $tahunKini ? ' · tahun berjalan' : '' }}</option>
                    @endforeach
                </select>
                <svg class="ta-caret" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>
            @error('tahun_anggaran')
                <div class="city-error">{{ $message }}</div>
            @enderror
        </div>

        {{-- Captcha --}}
        {{-- Ganti kode terasa instan: gambar berikutnya sudah diambil di latar belakang (server menerima 2 kode
             terakhir), jadi klik cuma menukar gambar. Tombol terkunci sebentar sampai cadangan baru siap. --}}
        <div class="city-field" x-data="captchaLogin('{{ route('captcha.login') }}')" x-init="$refs.capImg.complete && $refs.capImg.naturalWidth && siapkan()">
            <label for="captcha">Kode keamanan</label>
            <div class="cap-row">
                <img class="cap-img" x-ref="capImg"
                    src="{{ route('captcha.login') }}?t={{ microtime(true) }}" alt="Kode captcha: ketik huruf dan angka pada gambar"
                    width="200" height="52" @load="siapkan()">
                <button type="button" class="cap-ulang" :class="{ 'is-putar': putar }" :disabled="!cadangan && sibuk"
                    @click="ganti()" aria-label="Ganti kode captcha" title="Ganti kode">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </button>
                <input id="captcha" x-ref="cap" type="text" name="captcha" required maxlength="10" data-kosong="Kode keamanan belum diisi. Ketik huruf pada gambar."
                    inputmode="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                    placeholder="Ketik kode" class="cap-input @error('captcha') is-galat @enderror"
                    @if ($errors->has('captcha')) autofocus @endif
                    @error('captcha') aria-invalid="true" aria-describedby="galat-captcha" @enderror>
            </div>
            @error('captcha')
                <div class="city-error" id="galat-captcha" role="alert">{{ $message }}</div>
            @enderror
        </div>

        {{-- Tombol --}}
        <button type="submit" class="city-btn" :disabled="kirim">
            <span x-show="!kirim">Masuk</span>
            <span x-show="kirim" x-cloak>Memeriksa…</span>
        </button>
    </form>

    <style>
        .city-field input.is-galat { border-color: #fca5a5; background: #fff7f7; }
        .city-field input.is-galat:focus { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239, 68, 68, .14); }

        /* Tahun anggaran: dropdown senada dengan kolom isian */
        .city-field .ta-select {
            width: 100%; appearance: none; -webkit-appearance: none; cursor: pointer;
            padding: 10px 38px 10px 40px; border: 1.5px solid transparent; border-radius: 12px;
            font: inherit; font-size: .85rem; font-weight: 500; color: #111827; background: #f1f5f9; outline: none;
            transition: border-color .2s, box-shadow .2s, background-color .2s;
        }
        .city-field .ta-select:hover { background: #eaf0f7; }
        .city-field .ta-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, .15); background: #fff; }
        .city-field .ta-caret { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #6b7280; pointer-events: none; }

        /* Captcha */
        .cap-row { display: flex; align-items: center; gap: 6px; }
        .cap-img { flex: none; width: 138px; height: 36px; border-radius: 10px; background: #f1f5f9; object-fit: fill; user-select: none; }
        .cap-ulang { flex: none; display: grid; place-items: center; width: 32px; height: 32px; border-radius: 10px; border: 0; background: transparent; color: #64748b; cursor: pointer; transition: background-color .15s, color .15s; }
        .cap-ulang:hover { background: #eff6ff; color: #2563eb; }
        .cap-ulang:disabled { cursor: wait; opacity: .5; }
        .cap-ulang svg { width: 16px; height: 16px; }
        .cap-ulang.is-putar svg { animation: cap-putar .45s cubic-bezier(.32, .72, 0, 1); }
        @keyframes cap-putar { from { transform: rotate(0); } to { transform: rotate(-360deg); } }
        .city-field input.cap-input { flex: 1; min-width: 0; padding-left: 12px; padding-right: 12px; text-transform: uppercase; letter-spacing: .16em; font-weight: 600; }
        .city-field input.cap-input::placeholder { text-transform: none; letter-spacing: normal; font-weight: 400; }

        .city-btn:disabled { opacity: .75; cursor: progress; transform: none; }
        @media (max-width: 640px) { .city-field .ta-select { padding: 11px 40px 11px 42px; font-size: 16px; } }
    </style>

    <script>
        // Pesan "belum diisi" sendiri (bahasa Indonesia, di bawah kolom) menggantikan gelembung bawaan browser.
        function cekIsian(form) {
            let pertama = null;
            form.querySelectorAll('[required]').forEach((el) => {
                const kosong = !el.value.trim();
                tandaiKosong(el, kosong);
                if (kosong && !pertama) pertama = el;
            });
            if (pertama) pertama.focus();
            return !pertama;
        }

        function tandaiKosong(el, kosong) {
            const field = el.closest('.city-field');
            let pesan = field.querySelector('.galat-kosong');
            if (!kosong) {
                if (pesan) pesan.remove();
                if (!field.querySelector('.city-error:not(.galat-kosong)')) { el.classList.remove('is-galat'); el.removeAttribute('aria-invalid'); }
                return;
            }
            field.querySelectorAll('.city-error').forEach((e) => e.remove()); // ganti pesan server lama
            pesan = document.createElement('div');
            pesan.className = 'city-error galat-kosong';
            pesan.id = 'kosong-' + el.name;
            pesan.setAttribute('role', 'alert');
            pesan.textContent = el.dataset.kosong || 'Kolom ini belum diisi.';
            field.appendChild(pesan);
            el.classList.add('is-galat');
            el.setAttribute('aria-invalid', 'true');
            el.setAttribute('aria-describedby', pesan.id);
            if (!el.dataset.pantauKosong) {
                el.dataset.pantauKosong = '1';
                el.addEventListener('input', () => { if (el.value.trim()) tandaiKosong(el, false); });
            }
        }

        // Captcha login: simpan satu gambar cadangan (blob) supaya tombol ganti langsung menukar gambar.
        function captchaLogin(url) {
            return {
                cadangan: null, sibuk: false, putar: false, siap: false,
                siapkan() {
                    if (this.sibuk || this.cadangan) return;
                    if (!this.siap) { this.siap = true; } // dipanggil saat gambar pertama selesai dimuat
                    this.sibuk = true;
                    fetch(url + '?t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
                        .then((r) => r.ok ? r.blob() : Promise.reject())
                        .then((b) => { this.cadangan = URL.createObjectURL(b); })
                        .catch(() => {})
                        .finally(() => { this.sibuk = false; });
                },
                ganti() {
                    this.putar = false; requestAnimationFrame(() => { this.putar = true; });
                    this.$refs.cap.value = '';
                    this.$refs.cap.focus();
                    if (this.cadangan) {
                        const lama = this.$refs.capImg.src;
                        this.$refs.capImg.src = this.cadangan; // instan, tanpa menunggu server
                        this.cadangan = null;
                        if (lama.startsWith('blob:')) setTimeout(() => URL.revokeObjectURL(lama), 1000);
                        this.siapkan();
                    } else if (!this.sibuk) {
                        this.$refs.capImg.src = url + '?t=' + Date.now();
                    }
                },
            };
        }
    </script>

</x-guest-layout>
