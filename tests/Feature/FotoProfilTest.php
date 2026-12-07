<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Upload foto profil (PNG/JPG, maks. 2 MB) + profil di sidebar. */
class FotoProfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_png_di_bawah_2mb_tersimpan_di_disk_public(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.foto'), ['foto' => UploadedFile::fake()->image('saya.png', 300, 300)->size(500)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->foto_profil);
        $this->assertStringStartsWith('foto-profil/', $user->foto_profil);
        Storage::disk('public')->assertExists($user->foto_profil);
        $this->assertSame($user->profile_photo_url, $user->avatar_url);

        // Foto bisa dibuka lewat route aplikasi (tidak bergantung pada symlink public/storage)
        $this->actingAs($user)->get($user->profile_photo_url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_foto_yang_tidak_ada_balas_404(): void
    {
        $user = User::factory()->create(['foto_profil' => 'foto-profil/hilang.png']);

        $this->actingAs($user)->get(route('profile.foto.lihat', $user))->assertNotFound();
        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('file-nya nggak ketemu', false);
        $this->actingAs($user)->get(route('profile.foto.lihat', User::factory()->create()))->assertNotFound();
    }

    public function test_jpg_juga_diterima(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.foto'), ['foto' => UploadedFile::fake()->image('saya.jpg')->size(300)])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->foto_profil);
    }

    public function test_tepat_2mb_masih_boleh(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.foto'), ['foto' => UploadedFile::fake()->image('pas.png')->size(2048)])
            ->assertSessionHasNoErrors();
    }

    public function test_lebih_dari_2mb_ditolak_dengan_pesan_ramah(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.foto'), ['foto' => UploadedFile::fake()->image('besar.png')->size(2049)])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('fotoProfil', ['foto' => 'Fotonya kebesaran nih. Maksimal 2 MB, coba kecilkan dulu.']);

        $this->assertNull($user->fresh()->foto_profil);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_bukan_png_atau_jpg_ditolak(): void
    {
        $user = User::factory()->create();

        foreach ([
            UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->image('animasi.gif'),
            UploadedFile::fake()->create('palsu.png', 10, 'text/plain'), // berekstensi .png tapi isinya bukan gambar
        ] as $file) {
            $this->actingAs($user)
                ->post(route('profile.foto'), ['foto' => $file])
                ->assertSessionHasErrorsIn('fotoProfil', 'foto');
        }

        $this->assertNull($user->fresh()->foto_profil);
    }

    public function test_tanpa_file_ditolak(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('profile.foto'), [])
            ->assertSessionHasErrorsIn('fotoProfil', ['foto' => 'Pilih fotonya dulu, ya.']);
    }

    public function test_ganti_foto_menghapus_foto_lama(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.foto'), ['foto' => UploadedFile::fake()->image('a.png')]);
        $lama = $user->fresh()->foto_profil;

        $this->actingAs($user)->post(route('profile.foto'), ['foto' => UploadedFile::fake()->image('b.png')]);
        $baru = $user->fresh()->foto_profil;

        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);
    }

    public function test_hapus_foto(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('profile.foto'), ['foto' => UploadedFile::fake()->image('a.png')]);
        $path = $user->fresh()->foto_profil;

        $this->actingAs($user)->delete(route('profile.foto.hapus'))->assertSessionHas('success');

        $this->assertNull($user->fresh()->foto_profil);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_sidebar_menampilkan_nama_dan_jabatan_dari_pegawai(): void
    {
        $pegawai = Pegawai::create(['nama' => 'Siti Aminah', 'jabatan' => 'Analis Kebijakan Ahli Muda']);
        $user = User::factory()->create(['name' => 'Siti', 'pegawai_id' => $pegawai->id]);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Analis Kebijakan Ahli Muda');
    }

    public function test_jabatan_dicocokkan_dari_nama_kalau_belum_dihubungkan(): void
    {
        Pegawai::create(['nama' => 'Budi Santoso', 'jabatan' => 'Kepala Bagian Umum']);
        $user = User::factory()->create(['name' => 'budi santoso']);

        $this->assertSame('Kepala Bagian Umum', $user->jabatanTampil());
    }

    public function test_tanpa_jabatan_sidebar_pakai_label_role(): void
    {
        $user = User::factory()->create(['name' => 'Tanpa Data', 'role' => User::ROLE_TU_UNIT]);

        $this->assertNull($user->jabatanTampil());
        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('TU Unit');
    }

    public function test_admin_bisa_menghubungkan_akun_ke_data_pegawai(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_ADMIN, 'status_kepegawaian' => 'PNS']);
        $pegawai = Pegawai::create(['nama' => 'Rina Kartika', 'jabatan' => 'Kepala Subbagian TU']);

        $this->actingAs($admin)->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('Rina Kartika (Kepala Subbagian TU)');

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'status_kepegawaian' => 'PNS',
            'pegawai_id' => $pegawai->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Kepala Subbagian TU', $user->fresh()->jabatanTampil());
    }
}
