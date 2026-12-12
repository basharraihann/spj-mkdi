<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\CaptchaLogin;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Salah password berapa kali sebelum dikunci sementara (per username + perangkat/IP). */
    public const BATAS_SALAH = 5;

    /** Lama kunci sementara, dalam detik (15 menit). */
    public const LAMA_KUNCI = 900;

    /** Batas total percobaan dari satu IP (mencegah coba-coba banyak username). */
    private const BATAS_IP = 20;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'string', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username belum diisi.',
            'password.required' => 'Password belum diisi.',
            'captcha.required' => 'Kode captcha belum diisi.',
        ];
    }

    /**
     * Cek captcha, lalu username dan password. Pesannya dibedakan: username tidak terdaftar
     * atau password salah (beserta sisa percobaan sebelum dikunci sementara).
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (!CaptchaLogin::cocok($this->input('captcha'))) {
            RateLimiter::hit($this->kunciIp(), self::LAMA_KUNCI);

            throw ValidationException::withMessages([
                'captcha' => 'Kode captcha tidak sesuai. Coba ketik kode yang baru.',
            ]);
        }

        $username = trim((string) $this->input('username'));

        if (!User::where('username', $username)->exists()) {
            RateLimiter::hit($this->kunciIp(), self::LAMA_KUNCI);

            throw ValidationException::withMessages([
                'username' => 'Username tidak terdaftar. Cek lagi ejaannya, ya.',
            ]);
        }

        if (!Auth::attempt(['username' => $username, 'password' => (string) $this->input('password')])) {
            RateLimiter::hit($this->throttleKey(), self::LAMA_KUNCI);
            RateLimiter::hit($this->kunciIp(), self::LAMA_KUNCI);

            $sisa = RateLimiter::remaining($this->throttleKey(), self::BATAS_SALAH);
            $pesan = $sisa > 0
                ? "Password salah. Sisa {$sisa} kali percobaan lagi sebelum akun dikunci sementara."
                : 'Password salah. Akun dikunci sementara selama ' . (self::LAMA_KUNCI / 60) . ' menit.';

            throw ValidationException::withMessages(['password' => $pesan]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $kunci = null;
        if (RateLimiter::tooManyAttempts($this->throttleKey(), self::BATAS_SALAH)) {
            $kunci = $this->throttleKey();
        } elseif (RateLimiter::tooManyAttempts($this->kunciIp(), self::BATAS_IP)) {
            $kunci = $this->kunciIp();
        }

        if ($kunci === null) {
            return;
        }

        event(new Lockout($this));

        $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan login yang salah. Coba lagi dalam {$menit} menit.",
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim((string) $this->input('username'))) . '|' . $this->ip());
    }

    private function kunciIp(): string
    {
        return 'login-ip|' . $this->ip();
    }
}
