<?php

namespace Tests\Browser\OrangTua;

use Laravel\Dusk\Browser;
use Tests\Browser\BrowserTestCase;

class OrangTuaTest extends BrowserTestCase
{
    private const EMAIL = 'ortu1@titipanak.test';

    public function test_orang_tua_login_lewat_form_menuju_dashboard(): void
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

    public function test_orang_tua_membuka_paket_layanan(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/paket-layanan', 'Paket Layanan');
    }

    public function test_orang_tua_membuka_pendaftaran_saya(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/pendaftaran', 'Pendaftaran Saya');
    }

    public function test_orang_tua_membuka_data_anak(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/anak', 'Data Anak');
    }

    public function test_orang_tua_membuka_jadwal_anak(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/jadwal-anak', 'Jadwal Anak');
    }

    public function test_orang_tua_membuka_kabar_hari_ini(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/kabar-hari-ini', 'Kabar Hari Ini');
    }

    public function test_orang_tua_membuka_rincian_tagihan(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/tagihan', 'Rincian Tagihan');
    }

    public function test_orang_tua_membuka_izin_penjemputan(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/izin-penjemputan', 'Izin Penjemputan');
    }

    public function test_orang_tua_membuka_laporan_harian_anak(): void
    {
        $this->bukaSebagai(self::EMAIL, '/orang-tua/laporan-anak', 'Laporan Harian Anak');
    }

    public function test_orang_tua_ditolak_membuka_halaman_admin(): void
    {
        $this->ditolakSebagai(self::EMAIL, '/admin/akun');
    }

    public function test_orang_tua_ditolak_membuka_halaman_pengasuh(): void
    {
        $this->ditolakSebagai(self::EMAIL, '/pengasuh/presensi');
    }
}
