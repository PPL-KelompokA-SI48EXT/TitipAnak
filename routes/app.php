<?php

use App\Http\Controllers\FotoKabarAnakController;
use App\Livewire\Admin\AkunBuat;
use App\Livewire\Admin\AkunIndex;
use App\Livewire\Admin\AkunUbah;
use App\Livewire\Admin\AnakDetail as AnakDetailAdmin;
use App\Livewire\Admin\AnakIndex as AnakIndexAdmin;
use App\Livewire\Admin\AnakUbah as AnakUbahAdmin;
use App\Livewire\Admin\JadwalKegiatanBuat;
use App\Livewire\Admin\JadwalKegiatanIndex;
use App\Livewire\Admin\JadwalKegiatanUbah;
use App\Livewire\Admin\JadwalShiftBuat;
use App\Livewire\Admin\JadwalShiftGanti;
use App\Livewire\Admin\JadwalShiftIndex;
use App\Livewire\Admin\JadwalShiftUbah;
use App\Livewire\Admin\KelompokUsiaBuat;
use App\Livewire\Admin\KelompokUsiaIndex;
use App\Livewire\Admin\KelompokUsiaUbah;
use App\Livewire\Admin\LaporanInsidenIndex as AdminLaporanInsidenIndex;
use App\Livewire\Admin\LaporanPerkembanganIndex as AdminLaporanPerkembanganIndex;
use App\Livewire\Admin\MenuMakanBuat;
use App\Livewire\Admin\MenuMakanIndex;
use App\Livewire\Admin\MenuMakanUbah;
use App\Livewire\Admin\PaketLayananCreate;
use App\Livewire\Admin\PaketLayananIndex;
use App\Livewire\Admin\PendaftaranDetail as PendaftaranDetailAdmin;
use App\Livewire\Admin\PendaftaranIndex as PendaftaranIndexAdmin;
use App\Livewire\Admin\PengumumanBuat;
use App\Livewire\Admin\PengumumanIndex;
use App\Livewire\Admin\PengumumanUbah;
use App\Livewire\Admin\ProfilOrangTuaBuat;
use App\Livewire\Admin\ProfilOrangTuaIndex;
use App\Livewire\Admin\ProfilOrangTuaUbah;
use App\Livewire\Admin\ProfilPengasuhBuat;
use App\Livewire\Admin\ProfilPengasuhIndex;
use App\Livewire\Admin\ProfilPengasuhUbah;
use App\Livewire\Admin\RekapKehadiran;
use App\Livewire\Admin\TagihanIndex;
use App\Livewire\Dashboard;
use App\Livewire\OrangTua\AkunSaya;
use App\Livewire\OrangTua\AnakBuat;
use App\Livewire\OrangTua\AnakDetail;
use App\Livewire\OrangTua\AnakIndex;
use App\Livewire\OrangTua\CatatanKesehatanBuat;
use App\Livewire\OrangTua\CatatanKesehatanDetail;
use App\Livewire\OrangTua\CatatanKesehatanIndex;
use App\Livewire\OrangTua\CatatanKesehatanUbah;
use App\Livewire\OrangTua\IzinPenjemputanIndex as IzinPenjemputanIndexOrangTua;
use App\Livewire\OrangTua\JadwalAnak;
use App\Livewire\OrangTua\KabarHariIni;
use App\Livewire\OrangTua\LaporanAnakIndex;
use App\Livewire\OrangTua\LaporanPerkembanganIndex;
use App\Livewire\OrangTua\PaketLayananIndex as PaketLayananIndexOrangTua;
use App\Livewire\OrangTua\PendaftaranBuat;
use App\Livewire\OrangTua\PendaftaranDetail;
use App\Livewire\OrangTua\PendaftaranIndex;
use App\Livewire\OrangTua\PengumumanIndex as PengumumanIndexOrangTua;
use App\Livewire\OrangTua\PenjemputIndex;
use App\Livewire\OrangTua\ProfilSaya;
use App\Livewire\OrangTua\TagihanIndex as TagihanIndexOrangTua;
use App\Livewire\Pengasuh\CatatanKesehatanDetail as CatatanKesehatanDetailPengasuh;
use App\Livewire\Pengasuh\CatatanKesehatanIndex as CatatanKesehatanIndexPengasuh;
use App\Livewire\Pengasuh\IzinPenjemputanIndex as IzinPenjemputanIndexPengasuh;
use App\Livewire\Pengasuh\JadwalKegiatanHarian;
use App\Livewire\Pengasuh\JadwalSaya;
use App\Livewire\Pengasuh\KirimKabarAnak;
use App\Livewire\Pengasuh\LaporanHarianIndex;
use App\Livewire\Pengasuh\LaporanInsidenIndex;
use App\Livewire\Pengasuh\MenuMakanHariIni;
use App\Livewire\Pengasuh\PengumumanIndex as PengumumanIndexPengasuh;
use App\Livewire\Pengasuh\PenilaianBulananIndex;
use App\Livewire\Pengasuh\PenjemputIndex as PenjemputIndexPengasuh;
use App\Livewire\Pengasuh\Presensi;
use Illuminate\Support\Facades\Route;

// Halaman aplikasi yang membutuhkan login. Tambahkan route PBI baru di grup yang sesuai.
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::middleware('permission:kelola akun')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('akun', AkunIndex::class)->name('akun.index');
            Route::get('akun/buat', AkunBuat::class)->name('akun.buat');
            Route::get('akun/{user}/ubah', AkunUbah::class)->whereNumber('user')->name('akun.ubah');
            Route::get('pengasuh/profil', ProfilPengasuhIndex::class)->name('profil-pengasuh.index');
            Route::get('pengasuh/profil/buat', ProfilPengasuhBuat::class)->name('profil-pengasuh.buat');
            Route::get('pengasuh/profil/{profilPengasuh}/ubah', ProfilPengasuhUbah::class)->whereNumber('profilPengasuh')->name('profil-pengasuh.ubah');
            Route::get('orang-tua/profil', ProfilOrangTuaIndex::class)->name('profil-orang-tua.index');
            Route::get('orang-tua/profil/buat', ProfilOrangTuaBuat::class)->name('profil-orang-tua.buat');
            Route::get('orang-tua/profil/{profilOrangTua}/ubah', ProfilOrangTuaUbah::class)->whereNumber('profilOrangTua')->name('profil-orang-tua.ubah');
        });

    Route::middleware('permission:kelola jadwal')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('jadwal-shift', JadwalShiftIndex::class)->name('jadwal-shift.index');
            Route::get('jadwal-shift/buat', JadwalShiftBuat::class)->name('jadwal-shift.buat');
            Route::get('jadwal-shift/{jadwal}/ubah', JadwalShiftUbah::class)->name('jadwal-shift.ubah');
            Route::get('jadwal-shift/{jadwal}/ganti/{tanggal}', JadwalShiftGanti::class)
                ->where('tanggal', '[0-9]{4}-[0-9]{2}-[0-9]{2}')->name('jadwal-shift.ganti');

            Route::get('jadwal-kegiatan', JadwalKegiatanIndex::class)->name('jadwal-kegiatan.index');
            Route::get('jadwal-kegiatan/buat', JadwalKegiatanBuat::class)->name('jadwal-kegiatan.buat');
            Route::get('jadwal-kegiatan/{kegiatan}/ubah', JadwalKegiatanUbah::class)->name('jadwal-kegiatan.ubah');
        });

    Route::middleware('permission:lihat semua laporan')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('kehadiran', RekapKehadiran::class)->name('kehadiran.rekap');
        });

    Route::middleware('permission:kelola master data')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('paket-layanan', PaketLayananIndex::class)->name('paket-layanan.index');
            Route::get('paket-layanan/tambah', PaketLayananCreate::class)->name('paket-layanan.create');
        });

    Route::middleware('permission:verifikasi pendaftaran')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('pendaftaran', PendaftaranIndexAdmin::class)->name('pendaftaran.index');
            Route::get('pendaftaran/{pendaftaran}', PendaftaranDetailAdmin::class)->whereNumber('pendaftaran')->name('pendaftaran.detail');
            Route::get('anak', AnakIndexAdmin::class)->name('anak.index');
            Route::get('anak/{anak}', AnakDetailAdmin::class)->whereNumber('anak')->name('anak.detail');
            Route::get('anak/{anak}/ubah', AnakUbahAdmin::class)->whereNumber('anak')->name('anak.ubah');
        });

    Route::middleware('permission:kelola tagihan')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('tagihan', TagihanIndex::class)->name('tagihan.index');
        });

    Route::middleware('permission:kelola pengumuman')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('pengumuman', PengumumanIndex::class)
                ->name('pengumuman.index');

            Route::get('pengumuman/buat', PengumumanBuat::class)
                ->name('pengumuman.buat');

            Route::get('pengumuman/{pengumuman}/ubah', PengumumanUbah::class)
                ->whereNumber('pengumuman')
                ->name('pengumuman.ubah');
        });

    Route::middleware('permission:validasi izin penjemputan')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('penjemput', PenjemputIndexPengasuh::class)->name('penjemput.index');
            Route::get('izin-penjemputan', IzinPenjemputanIndexPengasuh::class)->name('izin-penjemputan.index');
        });

    Route::middleware('role:orang_tua')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('akun', AkunSaya::class)->name('akun');
            Route::get('profil', ProfilSaya::class)->name('profil');
        });

    Route::middleware('permission:kelola pendaftaran sendiri')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('paket-layanan', PaketLayananIndexOrangTua::class)->name('paket-layanan.index');
            Route::get('pendaftaran', PendaftaranIndex::class)->name('pendaftaran.index');
            Route::get('pendaftaran/buat', PendaftaranBuat::class)->name('pendaftaran.buat');
            Route::get('pendaftaran/{pendaftaran}', PendaftaranDetail::class)->whereNumber('pendaftaran')->name('pendaftaran.detail');
        });

    Route::middleware('permission:kelola data anak')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('anak', AnakIndex::class)->name('anak.index');
            Route::get('anak/{anak}', AnakDetail::class)
                ->whereNumber('anak')
                ->name('anak.detail');
            Route::get('catatan-kesehatan', CatatanKesehatanIndex::class)
                ->name('catatan-kesehatan.index');
            Route::get('anak/{anak}/catatan-kesehatan', CatatanKesehatanDetail::class)
                ->whereNumber('anak')
                ->name('catatan-kesehatan.detail');
            Route::get('anak/{anak}/catatan-kesehatan/buat', CatatanKesehatanBuat::class)
                ->whereNumber('anak')
                ->name('catatan-kesehatan.buat');
            Route::get('anak/{anak}/catatan-kesehatan/ubah', CatatanKesehatanUbah::class)
                ->whereNumber('anak')
                ->name('catatan-kesehatan.ubah');
            Route::get('pendaftaran/{pendaftaran}/anak/buat', AnakBuat::class)
                ->whereNumber('pendaftaran')
                ->name('anak.buat');
        });

    Route::middleware('permission:kelola penjemput')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('penjemput', PenjemputIndex::class)->name('penjemput.index');
        });

    Route::middleware('permission:ajukan izin penjemputan')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('izin-penjemputan', IzinPenjemputanIndexOrangTua::class)->name('izin-penjemputan.index');
        });

    Route::middleware('permission:bayar tagihan')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('tagihan', TagihanIndexOrangTua::class)->name('tagihan.index');
        });

    Route::middleware('permission:lihat jadwal anak')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('kabar-hari-ini/{pembaruan?}', KabarHariIni::class)->whereNumber('pembaruan')->name('kabar-hari-ini');
            Route::get('kabar-anak/{kabar}/foto', FotoKabarAnakController::class)->whereNumber('kabar')->name('kabar-anak.foto');
            Route::get('jadwal-anak', JadwalAnak::class)->name('jadwal-anak');
        });

    Route::middleware('permission:lihat jadwal sendiri')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('jadwal-saya', JadwalSaya::class)->name('jadwal-saya');
            Route::get('jadwal-kegiatan', JadwalKegiatanHarian::class)->name('jadwal-kegiatan');
            Route::get('kirim-kabar-anak', KirimKabarAnak::class)->name('kirim-kabar-anak');
            Route::get('menu-makan-hari-ini', MenuMakanHariIni::class)->name('menu-makan-hari-ini');
        });

    Route::middleware('permission:lihat catatan kesehatan')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('catatan-kesehatan', CatatanKesehatanIndexPengasuh::class)->name('catatan-kesehatan.index');
            Route::get('anak/{anak}/catatan-kesehatan', CatatanKesehatanDetailPengasuh::class)
                ->whereNumber('anak')
                ->name('catatan-kesehatan.detail');
        });

    Route::middleware('permission:presensi anak')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('presensi', Presensi::class)->name('presensi');
            // Check-out dan daftar kehadiran sekarang menyatu di halaman Presensi; tautan lama dialihkan.
            Route::redirect('check-out', '/pengasuh/presensi')->name('check-out');
            Route::redirect('kehadiran', '/pengasuh/presensi')->name('kehadiran');
        });

    Route::middleware('permission:kelola master data')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('kelompok-usia', KelompokUsiaIndex::class)
                ->name('kelompok-usia.index');
            Route::get('kelompok-usia/buat', KelompokUsiaBuat::class)
                ->name('kelompok-usia.buat');
            Route::get('kelompok-usia/{kelompokUsia}/ubah', KelompokUsiaUbah::class)
                ->name('kelompok-usia.ubah');
            Route::get('menu-makan/buat', MenuMakanBuat::class)
                ->name('menu-makan.buat');
            Route::get('menu-makan', MenuMakanIndex::class)
                ->name('menu-makan.index');
            Route::get('menu-makan/{menuMakan}/ubah', MenuMakanUbah::class)
                ->name('menu-makan.ubah');
        });

    // Pengumuman untuk Pengasuh
    Route::middleware('permission:lihat pengumuman pengasuh')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('pengumuman', PengumumanIndexPengasuh::class)
                ->name('pengumuman.index');
        });

    // Pengumuman untuk Orang Tua
    Route::middleware('permission:lihat pengumuman orang tua')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('pengumuman', PengumumanIndexOrangTua::class)
                ->name('pengumuman.index');
        });
    Route::middleware('permission:buat laporan harian')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('laporan-harian', LaporanHarianIndex::class)->name('laporan-harian.index');
        });
    Route::middleware('permission:lihat laporan anak')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('laporan-anak', LaporanAnakIndex::class)->name('laporan-anak.index');
        });
    Route::middleware('permission:buat laporan insiden')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('laporan-insiden', LaporanInsidenIndex::class)->name('laporan-insiden.index');
        });
    Route::middleware('permission:lihat semua laporan')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('laporan-insiden', AdminLaporanInsidenIndex::class)->name('laporan-insiden.index');
        });
    Route::middleware('permission:buat penilaian bulanan')
        ->prefix('pengasuh')
        ->name('pengasuh.')
        ->group(function () {
            Route::get('penilaian-bulanan', PenilaianBulananIndex::class)->name('penilaian-bulanan.index');
        });
    Route::middleware('permission:lihat laporan anak')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('laporan-anak', LaporanAnakIndex::class)->name('laporan-anak.index');
            Route::get('laporan-perkembangan', LaporanPerkembanganIndex::class)->name('laporan-perkembangan.index');
            Route::get('laporan-perkembangan/{laporanPerkembangan}/unduh', [LaporanPerkembanganIndex::class, 'unduh'])
                ->whereNumber('laporanPerkembangan')
                ->name('laporan-perkembangan.unduh');
        });
    Route::middleware('permission:lihat semua laporan')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('kehadiran', RekapKehadiran::class)->name('kehadiran.rekap');
            Route::get('laporan-insiden', AdminLaporanInsidenIndex::class)->name('laporan-insiden.index');
            Route::get('laporan-perkembangan', AdminLaporanPerkembanganIndex::class)->name('laporan-perkembangan.index');
            Route::get('laporan-perkembangan/{laporanPerkembangan}/unduh', [AdminLaporanPerkembanganIndex::class, 'unduh'])
                ->whereNumber('laporanPerkembangan')
                ->name('laporan-perkembangan.unduh');
        });
});
