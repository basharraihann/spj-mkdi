<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use NotificationChannels\WebPush\HasPushSubscriptions;


class User extends Authenticatable
{
    use HasFactory, Notifiable;
    use HasPushSubscriptions;


    // ===== Role =====
    public const ROLE_USER = 'user';
    public const ROLE_TU_UNIT = 'tu_unit';
    public const ROLE_TU_SEKRETARIAT = 'tu_sekretariat';
    public const ROLE_ESELON2 = 'eselon2';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    /**
     * Role lama sebelum TU dipecah jadi TU Unit dan TU Sekretariat.
     * Tidak bisa dipilih lagi di form. Hapus konstanta ini kalau sudah tidak dipakai di mana pun.
     */
    public const ROLE_TU = 'tu';

    /**
     * Label tampilan tiap role.
     */
    public const ROLE_LABELS = [
        self::ROLE_USER => 'Staf / User',
        self::ROLE_TU_UNIT => 'TU Unit',
        self::ROLE_TU_SEKRETARIAT => 'TU Sekretariat',
        self::ROLE_ESELON2 => 'Eselon II',
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_SUPER_ADMIN => 'Super Admin',
    ];

    public const AVATAR_STYLES = [
        'initials' => 'Inisial',
        'thumbs' => 'Jempol',
        'bottts' => 'Robot',
        'avataaars' => 'Kartun',
        'lorelei' => 'Lorelei',
        'notionists' => 'Notion',
        'adventurer' => 'Petualang',
        'fun-emoji' => 'Emoji',
        'shapes' => 'Bentuk',
    ];
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'unit_id',
        'password',
        'avatar_style',
        'avatar_seed',
        'status_kepegawaian',
        'pegawai_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * URL avatar dari DiceBear. Seed pakai username supaya tidak berubah kalau nama diganti.
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function () {
            // Foto yang diunggah sendiri selalu menang dari avatar DiceBear.
            if ($foto = $this->profile_photo_url) {
                return $foto;
            }

            $style = array_key_exists($this->avatar_style, self::AVATAR_STYLES)
                ? $this->avatar_style
                : 'initials';

            $base = $this->username ?: $this->name;
            $seed = $style === 'initials' ? $base : ($this->avatar_seed ?: $base);

            $params = ['seed' => $seed, 'backgroundColor' => 'e0e7ff', 'radius' => 50];
            if ($style === 'initials') {
                $params['textColor'] = '4f46e5';
            }

            return "https://api.dicebear.com/9.x/{$style}/svg?" . http_build_query($params);
        });
    }

    /**
     * URL foto profil yang diunggah (disk "public"), atau null kalau belum ada.
     * Dibaca juga oleh <x-avatar> dan KalenderDisposisiController::orang().
     */
    protected function profilePhotoUrl(): Attribute
    {
        // Lewat route Laravel (ProfileController::lihatFoto), bukan /storage/...,
        // jadi tetap tampil walau "php artisan storage:link" belum jalan / gagal di Windows.
        // ?v= berubah tiap foto diganti supaya browser tidak memakai foto lama dari cache.
        return Attribute::get(fn () => $this->foto_profil
            ? route('profile.foto.lihat', ['user' => $this->id, 'v' => substr(md5($this->foto_profil), 0, 8)])
            : null);
    }

    /**
     * Jabatan untuk ditampilkan (sidebar, profil). Urutannya:
     * 1. pegawai yang dihubungkan admin di User Manajemen (users.pegawai_id),
     * 2. kalau belum dihubungkan: pegawai yang namanya persis sama dengan nama akun,
     * 3. selain itu null (tampilan memakai label role sebagai gantinya).
     */
    public function jabatanTampil(): ?string
    {
        if ($this->jabatanCache !== false) {
            return $this->jabatanCache;
        }

        $pegawai = $this->pegawai;
        if (! $pegawai && filled($this->name)) {
            $nama = mb_strtolower(trim($this->name));
            $pegawai = Pegawai::query()
                ->whereRaw('LOWER(TRIM(nama)) = ?', [$nama])
                ->orWhereRaw('LOWER(TRIM(nama_gelar)) = ?', [$nama])
                ->first();
        }

        $jabatan = trim((string) $pegawai?->jabatan);

        return $this->jabatanCache = ($jabatan !== '' ? $jabatan : null);
    }

    /** Hasil jabatanTampil() per request (false = belum dihitung). */
    private string|null|false $jabatanCache = false;

    // ===== Relasi =====

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    // ===== Helper role =====

    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /**
     * Admin dan Super Admin diperlakukan setara.
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN], true);
    }

    /**
     * TU Unit atau TU Sekretariat.
     */
    public function isTu(): bool
    {
        return in_array($this->role, [self::ROLE_TU_UNIT, self::ROLE_TU_SEKRETARIAT], true);
    }

    public function isTuSekretariat(): bool
    {
        return $this->role === self::ROLE_TU_SEKRETARIAT;
    }

    public function isEselon2(): bool
    {
        return $this->role === self::ROLE_ESELON2;
    }

    /** Cache cakupan unit selama satu request. */
    private ?array $cakupanUnit = null;

    /**
     * Unit yang datanya (memo, agenda, nominatif, dst.) boleh dilihat dan diproses akun ini.
     * null = semua unit (admin / super admin).
     *
     * - TU Sekretariat: unitnya + unit di bawahnya (path). Kalau unitnya berjenis 'sesdep' atau
     *   ditandai is_sekretariat, dasarnya naik ke induk: TU Sesdep D2 memegang seluruh Deputi 2
     *   (Sesdep + Asdep 1-5). TU Sekretariat di Biro MKDI hanya memegang Biro MKDI.
     * - Role lain: unitnya sendiri.
     *
     * Jadi tidak perlu tag tambahan di akun: cukup unit akun + jenis unit di Struktur Unit.
     *
     * @return int[]|null
     */
    public function unitCakupan(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }
        if ($this->cakupanUnit !== null) {
            return $this->cakupanUnit;
        }

        $ids = $this->unit_id ? [(int) $this->unit_id] : [];

        if ($this->isTuSekretariat() && $this->unit_id) {
            $unit = Unit::find($this->unit_id);
            $dasar = $unit;
            if ($unit && $unit->parent_id && ($unit->jenis === 'sesdep' || $unit->is_sekretariat)) {
                $dasar = Unit::find($unit->parent_id) ?? $unit;
            }
            if ($dasar && filled($dasar->path)) {
                $ids = Unit::where('path', 'like', $dasar->path . '%')->pluck('id')->map(fn($i) => (int) $i)->all();
            }
        }

        return $this->cakupanUnit = array_values(array_unique($ids));
    }

    /** Cakupan berisi lebih dari satu unit (admin atau TU Sesdep). */
    public function cakupanLintasUnit(): bool
    {
        $c = $this->unitCakupan();

        return $c === null || count($c) > 1;
    }

    /**
     * Boleh approval di Monitoring Memo.
     */
    public function canApproveMemo(): bool
    {
        return in_array($this->role, [
            self::ROLE_TU_SEKRETARIAT,
            self::ROLE_ADMIN,
            self::ROLE_SUPER_ADMIN,
        ], true);
    }

    /**
     * Nama role untuk ditampilkan, contoh: "TU Sekretariat".
     */
    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }
}