<x-guest-layout title="Login" :split="true">

    <h2 class="city-card-title">Login</h2>
    <p class="city-card-sub">Masuk pakai username dan password kamu, ya</p>

    {{-- Session Status --}}
    @if (session('status'))
        <div class="city-status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        {{-- Username --}}
        <div class="city-field">
            <label for="username">Username</label>
            <div class="field-wrap">
                <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
                <input id="username" type="text" name="username" value="{{ old('username') }}"
                    placeholder="{{ __('Masukkan username') }}" required autofocus autocomplete="username" />
            </div>
            @error('username')
                <div class="city-error">{{ $message }}</div>
            @enderror
        </div>

        {{-- Password --}}
        <div x-data="{ show: false }">
            <div class="city-field">
                <label for="password">Password</label>
                <div class="field-wrap">
                    <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <input id="password" x-bind:type="show ? 'text' : 'password'" name="password"
                        placeholder="{{ __('Masukkan password') }}" required autocomplete="current-password" />
                    <button type="button" class="eye-btn" @click="show = !show"
                        x-bind:aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                        <svg x-show="!show" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="show" x-cloak class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>
            @error('password')
                <div class="city-error" style="margin-top:-10px; margin-bottom:10px;">{{ $message }}</div>
            @enderror
        </div>

        {{-- Tahun anggaran: isi aplikasi mengikuti tahun ini (bisa diganti lagi dari menu) --}}
        @php $tahunPilih = (int) old('tahun_anggaran', session(\App\Support\TahunAnggaran::KUNCI, now()->year)); @endphp
        <div class="city-field">
            <label for="tahun_anggaran">Tahun Anggaran</label>
            <div class="field-wrap">
                <svg class="field-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
                <select id="tahun_anggaran" name="tahun_anggaran" class="city-select">
                    @foreach (\App\Support\TahunAnggaran::pilihan() as $th)
                        <option value="{{ $th }}" @selected($th === $tahunPilih)>TA {{ $th }}</option>
                    @endforeach
                </select>
                <svg class="select-caret" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>
            @error('tahun_anggaran')
                <div class="city-error">{{ $message }}</div>
            @enderror
        </div>

        <style>
            .city-field .city-select {
                width: 100%; appearance: none; -webkit-appearance: none; cursor: pointer;
                padding: 12px 40px; border: 1.5px solid transparent; border-radius: 12px;
                font-size: 0.85rem; font-weight: 500; color: #111827; background: #f1f5f9; outline: none;
                transition: border-color .2s, box-shadow .2s;
            }
            .city-field .city-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, .15); background: #fff; }
            .city-field .select-caret { position: absolute; right: 13px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #6b7280; pointer-events: none; }
            @media (max-width: 640px) { .city-field .city-select { padding: 14px 42px; font-size: 16px; } }
        </style>

        {{-- Tombol --}}
        <button type="submit" class="city-btn">
            {{ __('Log in') }}
        </button>

    </form>

</x-guest-layout>