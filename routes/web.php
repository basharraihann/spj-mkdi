<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AgendaPdfController;
use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\AnggaranPemetaanController;
use App\Http\Controllers\BerkasFisikController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisposisiController;
use App\Http\Controllers\SuratTugasController;
use App\Http\Controllers\IkuController;
use App\Http\Controllers\JadwalPegawaiController;
use App\Http\Controllers\KalenderDisposisiController;
use App\Http\Controllers\KinerjaController;
use App\Http\Controllers\MakOptionController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\MemoNomorSettingController;
use App\Http\Controllers\MemoStatusController;
use App\Http\Controllers\MemoTahapController;
use App\Http\Controllers\MonitoringMemoController;
use App\Http\Controllers\NominatifController;
use App\Http\Controllers\NominatifCustomController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PejabatController;
use App\Http\Controllers\PerjanjianKinerjaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UnduhMassalController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('dashboard'));

/*
|--------------------------------------------------------------------------
| Dashboard: semua role
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])
    ->controller(DashboardController::class)
    ->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
        // Kalender agenda SPJ: hanya role yang melihat blok kalender di dashboard
        Route::get('/dashboard/kalender', 'kalender')
            ->middleware('role:user,admin,super_admin')
            ->name('dashboard.kalender');
    });

Route::middleware('auth')->group(function () {

    // Ganti tahun anggaran aktif (dipilih saat login, bisa diganti dari sidebar)
    Route::post('tahun-anggaran', function (\Illuminate\Http\Request $request) {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'in:' . implode(',', \App\Support\TahunAnggaran::pilihan())],
        ]);
        \App\Support\TahunAnggaran::set((int) $data['tahun']);

        // Buang parameter tanggal/tahun lama (?tahun=, ?tanggal=, ?dari=, ?bulan=, ...) dari alamat asal,
        // supaya semua halaman (termasuk kalender, jadwal pegawai, matriks) langsung ikut tahun baru.
        $asal = url()->previous();
        $bagian = parse_url($asal);
        parse_str($bagian['query'] ?? '', $q);
        $q = array_diff_key($q, array_flip(\App\Support\TahunAnggaran::PARAM_TANGGAL));
        $bersih = strtok($asal, '?') . ($q ? '?' . http_build_query($q) : '');

        return redirect($bersih)->with('success', 'Tahun anggaran diganti ke ' . $data['tahun'] . '.');
    })->name('tahun-anggaran.set');

    // Menu per role: super admin mencentang menu yang muncul (dan boleh dibuka) untuk tiap role
    Route::middleware('role:super_admin')
        ->controller(\App\Http\Controllers\MenuAksesController::class)
        ->prefix('pengaturan/menu-role')
        ->name('menu-akses.')
        ->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
            Route::delete('/', 'reset')->name('reset');
        });

    /*
    |--------------------------------------------------------------------------
    | Profile: semua role
    |--------------------------------------------------------------------------
    */
    Route::controller(ProfileController::class)
        ->prefix('profile')
        ->name('profile.')
        ->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::patch('/', 'update')->name('update');
            Route::delete('/', 'destroy')->name('destroy');
        });
    Route::patch('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::post('/profile/foto', [ProfileController::class, 'updateFoto'])->name('profile.foto');
    Route::delete('/profile/foto', [ProfileController::class, 'destroyFoto'])->name('profile.foto.hapus');
    Route::get('/profile/foto/{user}', [ProfileController::class, 'lihatFoto'])->whereNumber('user')->name('profile.foto.lihat');

    /*
    |--------------------------------------------------------------------------
    | Notifikasi (lonceng di top bar): semua akun yang login
    | - data: daftar notifikasi + jumlah belum dibaca (di-polling tiap 30 detik)
    | - baca-semua: tandai semua notifikasi sebagai dibaca
    | - buka: tandai satu notifikasi dibaca, lalu arahkan ke url-nya
    |--------------------------------------------------------------------------
    */
    Route::controller(NotifikasiController::class)
        ->prefix('notifikasi')
        ->name('notifikasi.')
        ->group(function () {
            Route::get('data', 'data')->name('data');
            Route::post('baca-semua', 'bacaSemua')->name('baca-semua');
            Route::get('{id}/buka', 'buka')->whereUuid('id')->name('buka');
        });

    /*
    |--------------------------------------------------------------------------
    | Unduh massal: semua role
    | Keuangan: lintas unit. Unit kerja: hanya unitnya sendiri (dicek di controller).
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:user,tu_unit,tu_sekretariat,admin,super_admin')
        ->controller(UnduhMassalController::class)
        ->prefix('unduh-massal')
        ->name('unduh.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'unduh')->name('zip');
            Route::get('excel', 'excel')->name('excel');
            Route::get('tanda-terima', 'tandaTerima')->name('tanda-terima');
        });

    /*
    |--------------------------------------------------------------------------
    | Agenda (SPJ): role user dan admin
    | (prefix 'agendas/{agenda}' dan name 'agendas.' otomatis ditambahkan ke semua
    |  route di grup ini, jadi path/nama di dalam grup JANGAN mengulang 'agendas')
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:user,admin,super_admin')->group(function () {

        Route::prefix('agendas/{agenda}')
            ->name('agendas.')
            ->group(function () {

                Route::controller(AgendaController::class)->group(function () {
                    // Step 2: rincian biaya
                    Route::get('peserta', 'pesertaForm')->name('peserta');
                    Route::post('peserta', 'pesertaStore')->name('peserta.store');

                    // Step 3: anggaran (MAK) & nomor memo
                    Route::get('anggaran', 'anggaranForm')->name('anggaran');
                    Route::post('anggaran', 'anggaranStore')->name('anggaran.store');

                    Route::get('dokumen', 'dokumenForm')->name('dokumen');
                    Route::post('dokumen', 'dokumenStore')->name('dokumen.store');
                    Route::post('dokumen/bulk', 'dokumenStoreAll')->name('dokumen.store-all');
                    Route::delete('dokumen/{dokumen}', 'dokumenDestroy')->name('dokumen.destroy');

                    // Perdin Jakarta: memo gabungan (agenda nyusul ikut nominatif + memo agenda induk)
                    Route::post('jakarta/gabung', 'gabungJakarta')->name('jakarta.gabung');
                    Route::post('jakarta/lepas', 'lepasJakarta')->name('jakarta.lepas');
                    Route::post('jakarta/kunci', 'kunciJakarta')->name('jakarta.kunci');
                    Route::get('jakarta/gabungan', 'gabunganJakarta')->name('jakarta.gabungan');
                });

                // Generate PDF (semua lewat AgendaPdfController)
                Route::controller(AgendaPdfController::class)->group(function () {
                    Route::get('spd/{pegawai}', 'generateSpd')->name('spd');
                    Route::get('nominatif/{status}', 'generateNominatif')->name('nominatif');
                    Route::get('memorandum/{status}/pdf', 'memorandumPdf')->name('memorandum.pdf');
                    Route::get('rincian-biaya/{pegawai}', 'generateRincianBiaya')->name('rincian-biaya');
                    Route::get('pengeluaran-riil/{pegawai}', 'generatePengeluaranRiil')->name('pengeluaran-riil');
                    Route::get('pegawai/{pegawai}/merge-pdf', 'generateMergedPdf')->name('merge-pdf');
                    Route::get('kompilasi-pdf', 'kompilasi')->name('kompilasi');
                });
            });

        Route::resource('agendas', AgendaController::class);
    });

    /*
    |--------------------------------------------------------------------------
    | Push notification: semua akun yang login
    | (sudah di dalam grup 'auth', jadi tidak perlu middleware 'auth' lagi)
    |--------------------------------------------------------------------------
    */
    Route::prefix('push')->name('push.')->group(function () {
        Route::get('key', [PushSubscriptionController::class, 'key'])->name('key');
        Route::post('simpan', [PushSubscriptionController::class, 'simpan'])->name('simpan');
        Route::post('hapus', [PushSubscriptionController::class, 'hapus'])->name('hapus');
    });

    /*
    |--------------------------------------------------------------------------
    | Pegawai: role tu dan admin (role tu_unit, tu_sekretariat, admin, super_admin)
    | Dropdown pegawai di form agenda/memo memakai model langsung, bukan route ini.
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:tu_unit,tu_sekretariat,admin,super_admin')->group(function () {
        Route::post('pegawais/reorder', [PegawaiController::class, 'reorder'])->name('pegawais.reorder');
        Route::resource('pegawais', PegawaiController::class);
    });

    /*
    |--------------------------------------------------------------------------
    | Nomor MAK: role tu dan admin
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:tu_unit,tu_sekretariat,admin,super_admin')->group(function () {
        Route::resource('mak-options', MakOptionController::class)
            ->except(['show', 'create', 'edit']);
    });

    /*
    |--------------------------------------------------------------------------
    | Rekap nomor memo (PNS & Non PNS, dari seluruh agenda)
    | Lihat daftar dan PDF: semua user login.
    | Buat, edit, hapus: operator unit dan admin (role user, admin, super_admin).
    |--------------------------------------------------------------------------
    */
    Route::controller(MemoController::class)
        ->prefix('nomor-memo')
        ->name('memo.')
        ->group(function () {
            Route::middleware('role:user,tu_unit,tu_sekretariat,admin,super_admin')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{memo}/pdf', 'pdf')->name('pdf');
            });

            Route::middleware('role:user,admin,super_admin')->group(function () {
                Route::get('berikutnya', 'nomorBerikutnya')->name('nomor-berikutnya');
                Route::get('create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{memo}/edit', 'edit')->name('edit');
                Route::put('{memo}', 'update')->name('update');
                Route::delete('{memo}', 'destroy')->name('destroy');
            });
        });

    /*
    |--------------------------------------------------------------------------
    | Pengaturan nomor memo (format nomor & nomor awal): admin saja
    | Path sengaja 'pengaturan/nomor-memo' supaya tidak bentrok dengan
    | 'nomor-memo/{memo}'.
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,super_admin')
        ->controller(MemoNomorSettingController::class)
        ->prefix('pengaturan/nomor-memo')
        ->name('memo.nomor-setting')
        ->group(function () {
            Route::get('/', 'edit');
            Route::put('/', 'update')->name('.update');
        });

    /*
    |--------------------------------------------------------------------------
    | Approval memo: TU Sekretariat dan admin (role tu_sekretariat, admin, super_admin)
    | Role tu_sekretariat, admin, super_admin (sama dengan $user->canApproveMemo()).
    | {memo} = entry-12, agenda-3-pns, agenda-3-non_pns
    |--------------------------------------------------------------------------
    */
    Route::patch('nomor-memo/{memo}/status', [MemoStatusController::class, 'update'])
        ->middleware('role:tu_sekretariat,admin,super_admin')
        ->where('memo', 'entry-\d+|agenda-\d+-(?:pns|non_pns)')
        ->name('memo.status');

    // Alur tahap memo
    Route::controller(MemoTahapController::class)
        ->prefix('nomor-memo')
        ->name('memo.')
        ->group(function () {
            $pola = 'entry-\d+|agenda-\d+-(?:pns|non_pns)';

            // Operator unit (akses unit dicek di controller lewat scope unit)
            Route::middleware('role:user,admin,super_admin')->group(function () use ($pola) {
                Route::post('{memo}/kirim', 'kirim')->where('memo', $pola)->name('kirim');
                Route::post('{memo}/ajukan-kembali', 'ajukan')->where('memo', $pola)->name('ajukan');
            });

            // Keuangan Sesdep / TU Sekretariat
            Route::middleware('role:tu_sekretariat,admin,super_admin')->group(function () use ($pola) {
                Route::post('pengajuan/{pengajuan}/putusan', 'putusan')->whereNumber('pengajuan')->name('pengajuan.putusan');
                Route::post('{memo}/verifikasi', 'verifikasi')->where('memo', $pola)->name('verifikasi');
                Route::post('{memo}/input-sakti', 'inputSakti')->where('memo', $pola)->name('input-sakti');
                Route::post('{memo}/ubah-nomor-sakti', 'ubahNomorSakti')->where('memo', $pola)->name('ubah-nomor-sakti');
                Route::post('{memo}/selesai-otp', 'selesaiOtp')->where('memo', $pola)->name('selesai-otp');
                Route::post('{memo}/berkas-fisik', [BerkasFisikController::class, 'simpan'])
                    ->where('memo', $pola)
                    ->name('berkas-fisik');
                Route::post('{memo}/tarik-kembali', 'tarikKembali')
                    ->where('memo', $pola)
                    ->name('tarik-kembali');
            });
        });

    /*
    |--------------------------------------------------------------------------
    | Monitoring memo
    | Lihat: semua role. Aksi massal (approval): role tu_sekretariat, admin, super_admin.
    |--------------------------------------------------------------------------
    */
    Route::get('monitoring-memo', [MonitoringMemoController::class, 'index'])
        ->middleware('role:user,tu_unit,tu_sekretariat,admin,super_admin')
        ->name('monitoring.index');
    Route::post('monitoring-memo/status-massal', [MonitoringMemoController::class, 'statusMassal'])
        ->middleware('role:tu_sekretariat,admin,super_admin')
        ->name('monitoring.status-massal');

    /*
    |--------------------------------------------------------------------------
    | Nominatif (dari agenda + nominatif mandiri): role user dan admin
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:user,admin,super_admin')
        ->prefix('nominatif')
        ->name('nominatif.')
        ->group(function () {

            // Nominatif custom (harus di atas route {nominatif})
            Route::controller(NominatifCustomController::class)->group(function () {
                Route::get('custom/create', 'create')->name('custom.create');
                Route::post('custom', 'store')->name('custom.store');
                Route::get('{nominatif}/custom/edit', 'edit')->name('custom.edit');
                Route::put('{nominatif}/custom', 'update')->name('custom.update');
                Route::get('{nominatif}/custom/pdf', 'pdf')->name('custom.pdf');
            });

            // Nominatif honorarium
            Route::controller(NominatifController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('pilih', 'pilih')->name('pilih');
                Route::get('create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{nominatif}/edit', 'edit')->name('edit');
                Route::put('{nominatif}', 'update')->name('update');
                Route::delete('{nominatif}', 'destroy')->name('destroy');
                Route::get('{nominatif}/pdf', 'pdf')->name('pdf');
            });
        });

    /*
    |--------------------------------------------------------------------------
    | Realisasi anggaran
    | - lihat dan export: semua role
    | - upload: admin saja
    | - pemetaan RO -> Unit: admin saja
    |--------------------------------------------------------------------------
    */
    Route::controller(AnggaranController::class)
        ->prefix('anggaran')
        ->name('anggaran.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('data', 'data')->name('data');
            Route::get('export', 'export')->name('export');

            Route::middleware('role:admin,super_admin')->group(function () {
                Route::get('upload', 'uploadForm')->name('upload');
                Route::post('upload', 'uploadStore')->name('upload.store');
                Route::get('upload/{upload}/file', 'download')->name('upload.file');
            });
        });

    Route::middleware('role:admin,super_admin')
        ->controller(AnggaranPemetaanController::class)
        ->prefix('anggaran/pemetaan')
        ->name('anggaran.pemetaan')
        ->group(function () {
            Route::get('/', 'index');
            Route::get('template', 'template')->name('.template');
            Route::post('upload', 'upload')->name('.upload');
        });

    /*
    |--------------------------------------------------------------------------
    | Surat Tugas (Persuratan)
    | - TU Unit, Eselon II (+ admin): daftar, buat, ubah, hapus, pratinjau live, PDF
    | - Data dibatasi per unit (BelongsToUnit)
    |--------------------------------------------------------------------------
    */
    Route::controller(SuratTugasController::class)
        ->prefix('surat-tugas')
        ->name('surat-tugas.')
        ->middleware('role:user,tu_unit,eselon2,admin,super_admin')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('pratinjau', 'pratinjau')->middleware('throttle:60,1')->name('pratinjau');
            Route::get('{suratTugas}/edit', 'edit')->whereNumber('suratTugas')->name('edit');
            Route::put('{suratTugas}', 'update')->whereNumber('suratTugas')->name('update');
            Route::delete('{suratTugas}', 'destroy')->whereNumber('suratTugas')->name('destroy');
            Route::get('{suratTugas}/pdf', 'pdf')->whereNumber('suratTugas')->name('pdf');
        });

    /*
    |--------------------------------------------------------------------------
    | Disposisi (Persuratan)
    | - halaman Disposisi (/disposisi): semua akun. Tab Daftar hanya untuk TU Unit, Eselon II
    |   (+ admin); akun lain otomatis masuk ke tab Kalender (dibatasi di DisposisiController@index)
    | - input, ubah, hapus, teruskan, batalkan: TU Unit, Eselon II (+ admin)
    | - detail, berkas, lembar PDF, feedback, selesaikan: semua akun yang terlibat (dicek di controller)
    |--------------------------------------------------------------------------
    */
    Route::controller(DisposisiController::class)
        ->prefix('disposisi')
        ->name('disposisi.')
        ->group(function () {
            Route::get('/', 'index')->name('index');

            // Salin agenda (teks WhatsApp) untuk TU di tab Daftar
            Route::get('salin-agenda', 'salinAgenda')
                ->middleware('role:tu_unit,tu_sekretariat,admin,super_admin')
                ->name('salin-agenda');

            Route::middleware('role:tu_unit,eselon2,admin,super_admin')->group(function () {
                Route::get('surat/create', 'create')->name('create');
                Route::post('surat/baca-undangan', 'bacaUndangan')->middleware('throttle:10,1')->name('baca-undangan');
                Route::post('surat', 'store')->name('store');
                Route::get('surat/{surat}/edit', 'edit')->whereNumber('surat')->name('edit');
                Route::put('surat/{surat}', 'update')->whereNumber('surat')->name('update');
                Route::delete('surat/{surat}', 'destroy')->whereNumber('surat')->name('destroy');
                Route::post('{disposisi}/teruskan', 'teruskan')->whereNumber('disposisi')->name('teruskan');
                Route::delete('{disposisi}/batalkan', 'batalkan')->whereNumber('disposisi')->name('batalkan');
                Route::put('{disposisi}/teruskan', 'ubahTeruskan')->whereNumber('disposisi')->name('teruskan.ubah');
            });

            Route::get('surat/{surat}', 'show')->whereNumber('surat')->name('show');
            Route::get('surat/{surat}/berkas', 'berkas')->whereNumber('surat')->name('berkas');
            Route::get('surat/{surat}/lembar', 'lembar')->whereNumber('surat')->name('lembar');
            Route::post('surat/{surat}/feedback', 'feedback')->whereNumber('surat')->name('feedback');

            Route::post('baca-lampiran', 'bacaLampiran')->middleware('throttle:12,1')->name('baca-lampiran');
            Route::post('{disposisi}/selesai', 'selesai')->whereNumber('disposisi')->name('selesai');
            Route::get('{disposisi}/laporan-berkas', 'berkasLaporan')->whereNumber('disposisi')->name('laporan-berkas');
        });

    /*
    |--------------------------------------------------------------------------
    | Master IKU (Sasaran Kegiatan + Indikator Kinerja per tahun): admin saja
    | Dipakai untuk menandai surat/disposisi. Pemilihan IKU di form disposisi
    | tetap lewat route disposisi di atas, bukan lewat sini.
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,super_admin')
        ->controller(IkuController::class)
        ->prefix('iku')
        ->name('iku.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('salin', 'salin')->name('salin');

            Route::post('sasaran', 'storeSasaran')->name('sasaran.store');
            Route::put('sasaran/{sasaran}', 'updateSasaran')->whereNumber('sasaran')->name('sasaran.update');
            Route::delete('sasaran/{sasaran}', 'destroySasaran')->whereNumber('sasaran')->name('sasaran.destroy');

            Route::post('kegiatan', 'storeKegiatan')->name('kegiatan.store');
            Route::put('kegiatan/{kegiatan}', 'updateKegiatan')->whereNumber('kegiatan')->name('kegiatan.update');
            Route::delete('kegiatan/{kegiatan}', 'destroyKegiatan')->whereNumber('kegiatan')->name('kegiatan.destroy');

            Route::post('/', 'store')->name('store');
            Route::put('{iku}', 'update')->whereNumber('iku')->name('update');
            Route::delete('{iku}', 'destroy')->whereNumber('iku')->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Kinerja (Persuratan): Eselon II, TU Sekretariat, admin
    | Tab (?tampil=): iku (IKU dan Anggaran), rapat (Ringkasan Rapat), kegiatan (Kegiatan dan IKU).
    | Data dibatasi per unit di KinerjaController (admin dan super admin melihat semua).
    | - ringkas: simpan ringkasan dari kegiatan yang dicentang di tab Kegiatan dan IKU
    | - ringkas/{ringkasan} (DELETE): hapus ringkasan (dicek unit di controller)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:user,eselon2,tu_sekretariat,admin,super_admin')->controller(KinerjaController::class)
        ->prefix('kinerja')
        ->name('kinerja.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('ringkas', 'ringkas')->name('ringkas');
            Route::post('ringkas/{ringkasan}/ai', 'ringkasAi')->whereNumber('ringkasan')->name('ringkas.ai');
            Route::delete('ringkas/{ringkasan}', 'hapus')->whereNumber('ringkasan')->name('ringkas.hapus');
        });

    // Alamat lama laporan IKU diarahkan ke halaman Kinerja (supaya bookmark tidak mati)
    Route::redirect('laporan/iku', '/kinerja');

    /*
    |--------------------------------------------------------------------------
    | Kalender Disposisi: semua akun
    | (tab Kalender sudah pindah ke /disposisi?tampil=kalender; /kalender?tab=kalender
    |  di-redirect ke sana oleh KalenderDisposisiController@index)
    | + hubungkan Google Calendar per akun (notifikasi disposisi di Google Calendar)
    |--------------------------------------------------------------------------
    */
    Route::controller(KalenderDisposisiController::class)
        ->prefix('kalender')
        ->name('kalender.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('events', 'events')->name('events');
            Route::get('surat/{surat}', 'detail')->whereNumber('surat')->name('detail');

            Route::get('google/hubungkan', 'googleHubungkan')->name('google.hubungkan');
            Route::get('google/callback', 'googleCallback')->name('google.callback');
            Route::post('google/sinkron', 'googleSinkron')->name('google.sinkron');
            Route::post('google/putuskan', 'googlePutuskan')->name('google.putuskan');
        });
    Route::get('kalender/jadwal', [JadwalPegawaiController::class, 'index'])->name('kalender.jadwal');

    /*
    |--------------------------------------------------------------------------
    | Perjanjian Kinerja (Persuratan): semua akun (data dibatasi unit lewat BelongsToUnit)
    | - Data Pejabat (pilihan Pihak Pertama/Kedua): kelola oleh role user, TU, admin
    | - PDF (GET)
    | Route 'pejabat' ditaruh di atas route {pk} supaya tidak bentrok.
    |--------------------------------------------------------------------------
    */
    Route::prefix('perjanjian-kinerja')
        ->name('pk.')
        ->group(function () {
            Route::middleware('role:user,tu_unit,tu_sekretariat,admin,super_admin')
                ->controller(PejabatController::class)
                ->prefix('pejabat')
                ->name('pejabat.')
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::put('{pejabat}', 'update')->whereNumber('pejabat')->name('update');
                    Route::delete('{pejabat}', 'destroy')->whereNumber('pejabat')->name('destroy');
                });

            Route::controller(PerjanjianKinerjaController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{pk}/edit', 'edit')->whereNumber('pk')->name('edit');
                Route::put('{pk}', 'update')->whereNumber('pk')->name('update');
                Route::delete('{pk}', 'destroy')->whereNumber('pk')->name('destroy');
                Route::get('{pk}/pdf', 'pdf')->whereNumber('pk')->name('pdf');
            });
        });

    /*
    |--------------------------------------------------------------------------
    | User manajemen: admin saja
    | (route show dihapus karena UserController tidak punya method show())
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,super_admin')
        ->resource('users', UserController::class)
        ->except('show');
});

require __DIR__ . '/auth.php';