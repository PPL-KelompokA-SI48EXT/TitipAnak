<?php

use App\Livewire\Admin\KelompokUsiaBuat;
use App\Livewire\Admin\JadwalShiftBuat;
use App\Livewire\Admin\JadwalShiftIndex;
use App\Livewire\Admin\JadwalShiftUbah;
use App\Livewire\Admin\PaketLayananCreate;
use App\Livewire\Admin\PaketLayananIndex;
use App\Livewire\Admin\PendaftaranDetail as PendaftaranDetailAdmin;
use App\Livewire\Admin\PendaftaranIndex as PendaftaranIndexAdmin;
use App\Livewire\Admin\TagihanIndex;
use App\Livewire\Dashboard;
use App\Livewire\OrangTua\PaketLayananIndex as PaketLayananIndexOrangTua;
use App\Livewire\OrangTua\PendaftaranBuat;
use App\Livewire\OrangTua\PendaftaranDetail;
use App\Livewire\OrangTua\PendaftaranIndex;
use App\Livewire\OrangTua\PenjemputIndex;
use App\Livewire\OrangTua\TagihanIndex as TagihanIndexOrangTua;
use App\Livewire\Pengasuh\PenjemputIndex as PenjemputIndexPengasuh;
use App\Livewire\Pengasuh\JadwalSaya;
use Illuminate\Support\Facades\Route;
use App\Livewire\Admin\KelompokUsiaIndex;
use App\Livewire\Admin\KelompokUsiaUbah;
use App\Livewire\Admin\MenuMakanBuat;
use App\Livewire\Admin\MenuMakanIndex;
use App\Livewire\Admin\MenuMakanUbah;
use App\Livewire\Pengasuh\MenuMakanHariIni;
use App\Livewire\Admin\PengumumanBuat;
use App\Livewire\Admin\PengumumanIndex;
use App\Livewire\Admin\PengumumanUbah;
use App\Livewire\Pengasuh\PengumumanIndex as PengumumanIndexPengasuh;
use App\Livewire\OrangTua\PengumumanIndex as PengumumanIndexOrangTua;


// Halaman aplikasi yang membutuhkan login. Tambahkan route PBI baru di grup yang sesuai.
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::middleware('permission:kelola jadwal')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('jadwal-shift', JadwalShiftIndex::class)->name('jadwal-shift.index');
            Route::get('jadwal-shift/buat', JadwalShiftBuat::class)->name('jadwal-shift.buat');
            Route::get('jadwal-shift/{jadwal}/ubah', JadwalShiftUbah::class)->name('jadwal-shift.ubah');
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

    Route::middleware('permission:kelola penjemput')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('penjemput', PenjemputIndex::class)->name('penjemput.index');
        });

    Route::middleware('permission:bayar tagihan')
        ->prefix('orang-tua')
        ->name('orang-tua.')
        ->group(function () {
            Route::get('tagihan', TagihanIndexOrangTua::class)->name('tagihan.index');
        });

    Route::middleware('permission:lihat jadwal sendiri')
    ->prefix('pengasuh')
    ->name('pengasuh.')
    ->group(function () {
        Route::get('jadwal-saya', JadwalSaya::class)->name('jadwal-saya');

        Route::get('menu-makan-hari-ini', MenuMakanHariIni::class)
            ->name('menu-makan-hari-ini');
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
});
