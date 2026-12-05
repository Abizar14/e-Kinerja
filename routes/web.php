<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\Auth\GantiSandiController;
use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BuktiController;
use App\Http\Controllers\CapaianController;
use App\Http\Controllers\CekDataController;
use App\Http\Controllers\EksporController;
use App\Http\Controllers\FaseController;
use App\Http\Controllers\IndikatorController;
use App\Http\Controllers\KelompokController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\LokasiController;
use App\Http\Controllers\MinilokakaryaController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PenetapanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PjMassalController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SalinTahunController;
use App\Http\Controllers\SasaranController;
use App\Http\Controllers\TautanController;
use App\Http\Controllers\VerifikasiCapaianController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute aplikasi e-Kinerja Puskesmas
|--------------------------------------------------------------------------
| Semua halaman wajib login. Tidak ada halaman daftar akun sendiri;
| akun hanya dibuat oleh Admin.
*/

// ---------------------------------------------------------------- Masuk
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'form'])->name('masuk');
    Route::post('/masuk', [MasukController::class, 'masuk'])->middleware('throttle:10,1');
});

Route::post('/keluar', [MasukController::class, 'keluar'])->middleware('auth')->name('keluar');

Route::middleware('auth')->group(function () {

    // ------------------------------------------------------- Ganti sandi
    Route::get('/ganti-sandi', [GantiSandiController::class, 'form'])->name('sandi.form');
    Route::post('/ganti-sandi', [GantiSandiController::class, 'simpan'])->name('sandi.simpan');

    // ----------------------------------------------------------- Beranda
    Route::get('/', BerandaController::class)->name('beranda');

    // -------------------------------------------- Halaman menanti fase
    Route::get('/segera/{modul}', FaseController::class)->name('fase');

    // ------------------------------------------------- Pegawai dan akun
    Route::get('/pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
    Route::get('/pegawai/tambah', [PegawaiController::class, 'create'])->name('pegawai.create');
    Route::post('/pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');

    Route::get('/pegawai/akun-massal', [AkunController::class, 'massalForm'])->name('pegawai.akun-massal');
    Route::post('/pegawai/akun-massal', [AkunController::class, 'massalBuat'])->name('pegawai.akun-massal.buat');
    Route::get('/pegawai/akun-massal/hasil', [AkunController::class, 'massalHasil'])->name('pegawai.akun-massal.hasil');

    Route::get('/pegawai/{pegawai}', [PegawaiController::class, 'show'])->name('pegawai.show');
    Route::put('/pegawai/{pegawai}', [PegawaiController::class, 'update'])->name('pegawai.update');
    Route::post('/pegawai/{pegawai}/alias', [PegawaiController::class, 'tambahAlias'])->name('pegawai.alias.tambah');
    Route::delete('/pegawai/{pegawai}/alias/{alias}', [PegawaiController::class, 'hapusAlias'])->name('pegawai.alias.hapus');
    Route::post('/pegawai/{pegawai}/akun', [AkunController::class, 'store'])->name('akun.store');

    Route::put('/akun/{akun}', [AkunController::class, 'perbarui'])->name('akun.perbarui');
    Route::post('/akun/{akun}/reset-sandi', [AkunController::class, 'resetSandi'])->name('akun.reset-sandi');

    // ----------------------------------------------- Indikator dan target
    Route::get('/indikator', [IndikatorController::class, 'index'])->name('indikator.index');
    Route::get('/indikator/tambah', [IndikatorController::class, 'create'])->name('indikator.create');
    Route::post('/indikator', [IndikatorController::class, 'store'])->name('indikator.store');

    Route::get('/indikator/salin-tahun', [SalinTahunController::class, 'form'])->name('indikator.salin-tahun');
    Route::post('/indikator/salin-tahun', [SalinTahunController::class, 'salin'])->name('indikator.salin-tahun.jalan');

    Route::post('/indikator/usulkan-semua', [PenetapanController::class, 'usulkanSemua'])->name('indikator.usulkan-semua');
    Route::post('/indikator/tetapkan-semua', [PenetapanController::class, 'tetapkanSemua'])->name('indikator.tetapkan-semua');

    Route::post('/indikator/pj-massal', PjMassalController::class)->name('indikator.pj-massal');

    Route::get('/indikator/{indikator}', [IndikatorController::class, 'edit'])->name('indikator.edit');
    Route::put('/indikator/{indikator}', [IndikatorController::class, 'update'])->name('indikator.update');

    Route::post('/indikator/{indikator}/usulkan', [PenetapanController::class, 'usulkan'])->name('indikator.usulkan');
    Route::post('/indikator/{indikator}/tetapkan', [PenetapanController::class, 'tetapkan'])->name('indikator.tetapkan');
    Route::post('/indikator/{indikator}/kembalikan', [PenetapanController::class, 'kembalikan'])->name('indikator.kembalikan');

    // ----------------------------------------------------------- Sasaran
    Route::get('/sasaran', [SasaranController::class, 'index'])->name('sasaran.index');
    Route::post('/sasaran', [SasaranController::class, 'simpan'])->name('sasaran.simpan');

    /*
     * Fase 1: pengisian capaian bulanan dan rekapnya.
     */
    Route::get('/capaian', [CapaianController::class, 'index'])->name('capaian.index');
    Route::post('/capaian', [CapaianController::class, 'simpan'])->name('capaian.simpan');
    Route::get('/bukti/{bukti}', [BuktiController::class, 'unduh'])->name('bukti.unduh');
    Route::get('/kop/logo', [PengaturanController::class, 'logo'])->name('kop.logo');

    Route::get('/capaian/verifikasi-bulan', [VerifikasiCapaianController::class, 'konfirmasiBulan'])
        ->name('capaian.verifikasi-bulan.konfirmasi');
    Route::post('/capaian/verifikasi-bulan', [VerifikasiCapaianController::class, 'verifikasiBulan'])
        ->name('capaian.verifikasi-bulan');
    Route::get('/capaian/{capaian}/periksa', [VerifikasiCapaianController::class, 'periksa'])
        ->name('capaian.periksa');
    Route::post('/capaian/{capaian}/kembalikan', [VerifikasiCapaianController::class, 'kembalikan'])
        ->name('capaian.kembalikan');
    Route::post('/capaian/{capaian}/verifikasi', [VerifikasiCapaianController::class, 'verifikasi'])
        ->name('capaian.verifikasi');
    Route::post('/capaian/{capaian}/buka-kunci', [VerifikasiCapaianController::class, 'bukaKunci'])
        ->name('capaian.buka-kunci');

    Route::get('/rekap/spm', [RekapController::class, 'spm'])->name('rekap.spm');
    Route::get('/rekap/mutu', [RekapController::class, 'mutu'])->name('rekap.mutu');
    Route::get('/rekap/pkp', [RekapController::class, 'pkp'])->name('rekap.pkp');

    // ----------------------------------------------------------- Laporan
    Route::get('/laporan/minilokakarya', [MinilokakaryaController::class, 'index'])->name('minilokakarya.index');
    Route::post('/laporan/minilokakarya', [MinilokakaryaController::class, 'simpan'])->name('minilokakarya.simpan');
    Route::get('/laporan/minilokakarya/undangan', [MinilokakaryaController::class, 'undangan'])->name('minilokakarya.undangan');
    Route::get('/laporan/minilokakarya/daftar-hadir', [MinilokakaryaController::class, 'daftarHadir'])->name('minilokakarya.daftar-hadir');
    Route::get('/laporan/ekspor', [EksporController::class, 'index'])->name('ekspor.index');
    Route::get('/laporan/ekspor/{jenis}', [EksporController::class, 'unduh'])
        ->whereIn('jenis', ['spm', 'mutu', 'pkp'])->name('ekspor.unduh');

    // --------------------------------------------------- Posyandu/lokasi
    Route::get('/lokasi', [LokasiController::class, 'index'])->name('lokasi.index');
    Route::get('/lokasi/tambah', [LokasiController::class, 'create'])->name('lokasi.create');
    Route::post('/lokasi', [LokasiController::class, 'store'])->name('lokasi.store');
    Route::get('/lokasi/{lokasi}', [LokasiController::class, 'edit'])->name('lokasi.edit');
    Route::put('/lokasi/{lokasi}', [LokasiController::class, 'update'])->name('lokasi.update');

    // ------------------------------------------------ Tautan pelaporan
    Route::get('/tautan', [TautanController::class, 'index'])->name('tautan.index');
    Route::get('/tautan/tambah', [TautanController::class, 'create'])->name('tautan.create');
    Route::post('/tautan', [TautanController::class, 'store'])->name('tautan.store');
    Route::get('/tautan/{tautan}/ubah', [TautanController::class, 'edit'])->name('tautan.edit');
    Route::put('/tautan/{tautan}', [TautanController::class, 'update'])->name('tautan.update');
    Route::delete('/tautan/{tautan}', [TautanController::class, 'destroy'])->name('tautan.destroy');

    // ------------------------------------------------ Klaster & kelompok
    Route::get('/kelompok', [KelompokController::class, 'index'])->name('kelompok.index');
    Route::post('/kelompok', [KelompokController::class, 'store'])->name('kelompok.store');
    Route::put('/kelompok/{kelompok}', [KelompokController::class, 'update'])->name('kelompok.update');

    // -------------------------------------------------- Data perlu dicek
    Route::get('/perlu-dicek', [CekDataController::class, 'index'])->name('cekdata.index');
    Route::post('/perlu-dicek/{nama}/cocokkan', [CekDataController::class, 'cocokkan'])->name('cekdata.cocokkan');
    Route::post('/perlu-dicek/{nama}/bukan-pegawai', [CekDataController::class, 'bukanPegawai'])->name('cekdata.bukan-pegawai');

    // ----------------------------------------------------- Log & setelan
    Route::get('/log', [LogController::class, 'index'])->name('log.index');
    Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan.edit');
    Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
});
