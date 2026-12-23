<?php

namespace Tests\Browser\Admin;

use Laravel\Dusk\Browser;
use Tests\Browser\BrowserTestCase;

class AdminTest extends BrowserTestCase
{
    private const EMAIL = 'admin@titipanak.test';

    public function test_admin_login_lewat_form_menuju_dashboard(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('input[wire\\:model="email"]', self::EMAIL)
                ->type('input[wire\\:model="password"]', 'password')
                ->press('Masuk ke Akun')
                ->waitForLocation('/dashboard')
                ->assertSee('Halo');
        });
    }

    public function test_login_gagal_dengan_kata_sandi_salah(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('input[wire\\:model="email"]', self::EMAIL)
                ->type('input[wire\\:model="password"]', 'salah-total')
                ->press('Masuk ke Akun')
                ->pause(1500)
                ->assertPathIs('/login');
        });
    }

    public function test_admin_melihat_daftar_akun(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/akun', 'Daftar Akun Pengguna');
    }

    public function test_admin_membuka_kelompok_usia(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/kelompok-usia', 'Kelompok Usia');
    }

    public function test_admin_membuka_menu_makan(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/menu-makan', 'Daftar Menu Makan');
    }

    public function test_admin_membuka_pengumuman(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/pengumuman', 'Daftar Pengumuman');
    }

    public function test_admin_membuka_paket_layanan(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/paket-layanan', 'Paket Layanan');
    }

    public function test_admin_membuka_pendaftaran_masuk(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/pendaftaran', 'Pendaftaran');
    }

    public function test_admin_membuka_tagihan(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/tagihan', 'Terbitkan Tagihan');
    }

    public function test_admin_membuka_jadwal_shift(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/jadwal-shift', 'Jadwal Shift');
    }

    public function test_admin_membuka_jadwal_kegiatan(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/jadwal-kegiatan', 'Jadwal Kegiatan');
    }

    public function test_admin_membuka_rekap_kehadiran(): void
    {
        $this->bukaSebagai(self::EMAIL, '/admin/kehadiran', 'Rekap Kehadiran');
    }

    public function test_admin_ditolak_membuka_halaman_pengasuh(): void
    {
        $this->ditolakSebagai(self::EMAIL, '/pengasuh/presensi');
    }

    public function test_admin_ditolak_membuka_halaman_orang_tua(): void
    {
        $this->ditolakSebagai(self::EMAIL, '/orang-tua/tagihan');
    }
}
