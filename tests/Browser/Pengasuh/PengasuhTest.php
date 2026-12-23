<?php

namespace Tests\Browser\Pengasuh;

use Laravel\Dusk\Browser;
use Tests\Browser\BrowserTestCase;

class PengasuhTest extends BrowserTestCase
{
    private const EMAIL = 'pengasuh1@titipanak.test';

    public function test_pengasuh_login_lewat_form_menuju_dashboard(): void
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

    public function test_pengasuh_membuka_jadwal_saya(): void
    {
        $this->bukaSebagai(self::EMAIL, '/pengasuh/jadwal-saya', 'Jadwal Saya');
    }

    public function test_pengasuh_membuka_jadwal_kegiatan_harian(): void
    {
        $this->bukaSebagai(self::EMAIL, '/pengasuh/jadwal-kegiatan', 'Jadwal Kegiatan');
    }

    public function test_pengasuh_membuka_presensi(): void
    {
        $this->bukaSebagai(self::EMAIL, '/pengasuh/presensi', 'Presensi');
    }

    public function test_pengasuh_membuka_daftar_penjemput(): void
    {
        $this->bukaSebagai(self::EMAIL, '/pengasuh/penjemput', 'Daftar Penjemput Terdaftar');
    }

    public function test_pengasuh_membuka_laporan_harian(): void
    {
        $this->bukaSebagai(self::EMAIL, '/pengasuh/laporan-harian', 'Laporan Harian');
    }

    public function test_pengasuh_ditolak_membuka_halaman_admin(): void
    {
        $this->ditolakSebagai(self::EMAIL, '/admin/akun');
    }

    public function test_pengasuh_ditolak_membuka_halaman_orang_tua(): void
    {
        $this->ditolakSebagai(self::EMAIL, '/orang-tua/anak');
    }
}
