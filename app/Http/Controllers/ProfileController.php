<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Update the user's avatar (DiceBear style + seed).
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'avatar_style' => ['required', Rule::in(array_keys(User::AVATAR_STYLES))],
            'avatar_seed' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Avatar baru sudah terpasang!');
    }

    /** Batas ukuran foto profil dalam KB (2 MB). */
    public const FOTO_MAKS_KB = 2048;

    /**
     * Unggah / ganti foto profil (PNG atau JPG, maks. 2 MB). Foto lama dihapus dari disk.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $batasPhp = $this->batasUploadPhpKb();

        $request->validateWithBag('fotoProfil', [
            'foto' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:' . self::FOTO_MAKS_KB],
        ], [
            'foto.required' => 'Pilih fotonya dulu, ya.',
            // Error "uploaded" = PHP menolak file sebelum sampai ke Laravel (biasanya upload_max_filesize di php.ini).
            'foto.uploaded' => $batasPhp !== null && $batasPhp < self::FOTO_MAKS_KB
                ? 'Fotonya ditolak server karena batas upload PHP baru ' . $this->formatKb($batasPhp) . '. Minta admin naikkan upload_max_filesize di php.ini jadi 3M, atau pakai foto yang lebih kecil.'
                : 'Fotonya gagal diunggah. Coba pastikan ukurannya di bawah 2 MB, lalu ulangi.',
            'foto.file' => 'Fotonya gagal diunggah. Coba ulangi, ya.',
            'foto.image' => 'Itu sepertinya bukan gambar. Pakai file PNG atau JPG, ya.',
            'foto.mimes' => 'Formatnya belum cocok. Pakai file PNG atau JPG, ya.',
            'foto.max' => 'Fotonya kebesaran nih. Maksimal 2 MB, coba kecilkan dulu.',
        ]);

        $user = $request->user();
        $lama = $user->foto_profil;

        try {
            $baru = $request->file('foto')->store('foto-profil', 'public');
        } catch (\Throwable $e) {
            report($e);
            $baru = false;
        }

        if (! $baru) {
            return back()
                ->withErrors(['foto' => 'Fotonya belum bisa disimpan di server (folder storage/app/public nggak bisa ditulis). Coba lagi, atau kabari admin.'], 'fotoProfil')
                ->with('error', 'Foto profil gagal disimpan.');
        }

        $user->foto_profil = $baru;
        $user->save();

        if ($lama && $lama !== $baru) {
            Storage::disk('public')->delete($lama);
        }

        return back()->with('success', 'Mantap, foto profil kamu sudah terpasang!');
    }

    /**
     * Kirim file foto profil. Dipakai supaya foto tampil tanpa bergantung pada symlink public/storage.
     */
    public function lihatFoto(User $user)
    {
        $path = $user->foto_profil;
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    /** upload_max_filesize dari php.ini dalam KB (null kalau tidak terbaca). */
    private function batasUploadPhpKb(): ?int
    {
        $v = trim((string) ini_get('upload_max_filesize'));
        if ($v === '' || ! preg_match('/^(\d+(?:\.\d+)?)\s*([kmg]?)/i', $v, $m)) {
            return null;
        }
        $kali = ['' => 1 / 1024, 'k' => 1, 'm' => 1024, 'g' => 1024 * 1024][strtolower($m[2])];

        return (int) floor((float) $m[1] * $kali);
    }

    private function formatKb(int $kb): string
    {
        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1), '0'), '.') . ' MB' : $kb . ' KB';
    }

    /**
     * Hapus foto profil, kembali ke avatar biasa.
     */
    public function destroyFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
            $user->foto_profil = null;
            $user->save();
        }

        return back()->with('success', 'Foto profil sudah dihapus. Sekarang pakai avatar biasa dulu, ya.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}