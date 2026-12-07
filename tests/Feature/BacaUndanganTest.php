<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BacaUndangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Upload undangan -> AI mengisi form disposisi. AI asli tidak pernah dipanggil (Http::fake). */
class BacaUndanganTest extends TestCase
{
    use RefreshDatabase;

    private const GEMINI = 'generativelanguage.googleapis.com/*';
    private const GROQ = 'api.groq.com/*';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.gemini.key' => 'kunci-palsu',
            'services.gemini.model' => 'model-utama',
            'services.gemini.model_cadangan' => 'model-cadangan',
            'services.groq.key' => null,
        ]);
    }

    private function tu(): User
    {
        return User::factory()->create(['role' => User::ROLE_TU_UNIT]);
    }

    private function jawabanGemini(string $teks): array
    {
        return ['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => $teks]]]]];
    }

    private function pdfBerteks(): UploadedFile
    {
        $isi = Pdf::loadHTML('<p>Nomor: 45/UND/XII/2026. Hal: Undangan Rapat Koordinasi Ketahanan Pangan. '
            . 'Hari Senin, 14 Desember 2026 pukul 09.00 s.d. 12.00 WIB di Ruang Rapat Lt. 3.</p>')->output();

        return UploadedFile::fake()->createWithContent('undangan.pdf', $isi);
    }

    public function test_undangan_pdf_dibaca_dan_isian_dirapikan(): void
    {
        $json = json_encode([
            'nomor_surat' => '45/UND/XII/2026',
            'asal_surat' => '  Deputi   Bidang Koordinasi Ketersediaan Pangan ',
            'tanggal_surat' => '2026-12-05',
            'perihal' => 'Undangan Rapat Koordinasi',
            'isi_ringkas' => "Rapat membahas stok beras.\nMohon konfirmasi.",
            'sifat' => 'Segera',
            'lampiran' => '-',
            'jenis' => 'surat_masuk',
            'tanggal_kegiatan' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
            'waktu_mulai' => '9.00',
            'waktu_selesai' => '12.00',
            'tempat' => 'Ruang Rapat Lt. 3',
            'link_daring' => 'https://zoom.us/j/123456789',
            'batas_waktu' => null,
        ]);
        Http::fake([self::GEMINI => Http::response($this->jawabanGemini("```json\n{$json}\n```"))]);

        $res = $this->actingAs($this->tu())->postJson(route('disposisi.baca-undangan'), ['file' => $this->pdfBerteks()]);

        $res->assertOk()->assertExactJson(['isian' => [
            'nomor_surat' => '45/UND/XII/2026',
            'asal_surat' => 'Deputi Bidang Koordinasi Ketersediaan Pangan',
            'tanggal_surat' => '2026-12-05',
            'perihal' => 'Undangan Rapat Koordinasi',
            'isi_ringkas' => "Rapat membahas stok beras.\nMohon konfirmasi.",
            'sifat' => 'segera',
            'jenis' => 'surat_masuk',
            'tanggal_kegiatan' => '2026-12-14',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '12:00',
            'tempat' => 'Ruang Rapat Lt. 3',
            'link_daring' => 'https://zoom.us/j/123456789',
        ]]);

        // Berkas dikirim langsung ke Gemini sebagai dokumen
        Http::assertSent(fn (HttpRequest $r) => $r['model'] === 'model-utama'
            && $r['input'][1]['type'] === 'document'
            && $r['input'][1]['mime_type'] === 'application/pdf');
    }

    public function test_nilai_aneh_dari_ai_dibuang(): void
    {
        $hasil = BacaUndangan::normalisasi([
            'nomor_surat' => ['bukan', 'teks'],
            'asal_surat' => '<b>Bapanas</b>',
            'tanggal_surat' => '05-12-2026',
            'tanggal_kegiatan' => '2026-02-30',
            'tanggal_selesai' => '2026-12-20',
            'waktu_mulai' => '25:00',
            'link_daring' => 'zoom.us/j/1',
            'sifat' => 'penting sekali',
            'jenis' => 'nota_pimpinan',
            'perihal' => 'null',
            'batas_waktu' => '1990-01-01',
        ]);

        $this->assertSame(['asal_surat' => 'Bapanas'], $hasil);

        // Jam selesai sebelum jam mulai dibuang; rentang tanggal yang benar dipertahankan
        $this->assertSame([
            'tanggal_kegiatan' => '2026-12-14',
            'tanggal_selesai' => '2026-12-16',
            'waktu_mulai' => '13:30',
        ], BacaUndangan::normalisasi([
            'tanggal_kegiatan' => '2026-12-14', 'tanggal_selesai' => '2026-12-16',
            'waktu_mulai' => '13:30', 'waktu_selesai' => '10:00',
        ]));
    }

    public function test_gemini_gagal_pakai_groq_dengan_teks_pdf(): void
    {
        config(['services.groq.key' => 'groq-palsu']);
        Http::fake([
            self::GEMINI => Http::response(['error' => ['message' => 'kuota habis']], 429),
            self::GROQ => Http::response(['choices' => [['message' => ['content' => '{"nomor_surat":"45/UND/XII/2026","perihal":"Rakor"}']]]]),
        ]);

        $this->actingAs($this->tu())
            ->postJson(route('disposisi.baca-undangan'), ['file' => $this->pdfBerteks()])
            ->assertOk()
            ->assertExactJson(['isian' => ['nomor_surat' => '45/UND/XII/2026', 'perihal' => 'Rakor']]);

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'groq.com')
            && str_contains($r['messages'][0]['content'], 'Rapat Koordinasi Ketahanan Pangan'));
    }

    public function test_gambar_tanpa_gemini_ditolak_dengan_ramah(): void
    {
        config(['services.gemini.key' => null, 'services.groq.key' => 'groq-palsu']);
        Http::fake();

        $this->actingAs($this->tu())
            ->postJson(route('disposisi.baca-undangan'), ['file' => UploadedFile::fake()->image('undangan.jpg')])
            ->assertStatus(422)
            ->assertJsonPath('galat', fn ($p) => str_contains($p, 'Isi manual'));

        Http::assertNothingSent();
    }

    public function test_tanpa_api_key_dan_jawaban_rusak(): void
    {
        config(['services.gemini.key' => null]);
        $this->actingAs($tu = $this->tu())
            ->postJson(route('disposisi.baca-undangan'), ['file' => $this->pdfBerteks()])
            ->assertStatus(422)
            ->assertJsonPath('galat', fn ($p) => str_contains($p, 'belum aktif'));

        config(['services.gemini.key' => 'kunci-palsu']);
        Http::fake([self::GEMINI => Http::response($this->jawabanGemini('Maaf, saya tidak bisa membaca dokumen ini.'))]);
        $this->actingAs($tu)
            ->postJson(route('disposisi.baca-undangan'), ['file' => $this->pdfBerteks()])
            ->assertStatus(422)
            ->assertJsonPath('galat', fn ($p) => str_contains($p, 'bingung'));
    }

    public function test_validasi_berkas_dan_hak_akses(): void
    {
        Http::fake();

        $this->actingAs($this->tu())
            ->postJson(route('disposisi.baca-undangan'), ['file' => UploadedFile::fake()->create('surat.docx', 10)])
            ->assertStatus(422)->assertJsonValidationErrors('file');

        $this->actingAs($this->tu())
            ->postJson(route('disposisi.baca-undangan'), ['file' => UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors('file');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_USER]))
            ->postJson(route('disposisi.baca-undangan'), ['file' => $this->pdfBerteks()])
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_form_input_menampilkan_kartu_upload(): void
    {
        $this->actingAs($this->tu())
            ->get(route('disposisi.create'))
            ->assertOk()
            ->assertSee('Biar AI yang isi')
            ->assertSee('surat\\/baca-undangan', false);
    }
}
