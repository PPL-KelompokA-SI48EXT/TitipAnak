<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 7: penilaian perkembangan bulanan.
 * Pengasuh (menilai anak) -> Orang tua (membaca rapor) -> Admin (mengawasi).
 */
class PenilaianBulananTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
    }

    public function test_penilaian_bulanan_dari_pengasuh_sampai_dibaca_orang_tua_dan_admin(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Pengasuh menilai perkembangan Rafi bulan ini.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/penilaian-bulanan')
                ->waitFor('button[wire\\:click^="bukaForm("]')
                ->click('button[wire\\:click^="bukaForm("]')
                ->waitFor('#catatan_motorik')
                ->type('#catatan_motorik', 'Sudah berjalan stabil dan mulai berlari kecil.')
                ->type('#catatan_bahasa', 'Mengucapkan sekitar sepuluh kata sederhana.')
                ->type('#catatan_sosial', 'Mau bermain bergantian dengan teman.')
                ->type('#catatan_kognitif', 'Dapat menyusun tiga balok menjadi menara.')
                ->type('#catatan_umum', 'Perkembangan sesuai usia.')
                ->click('form[wire\\:submit="simpanPenilaian"] button[type="submit"]')
                ->waitForText('berhasil');

            $this->keluar($browser);

            // 2. Orang tua membaca penilaian anaknya.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/laporan-perkembangan')
                ->waitForText('Sudah berjalan stabil dan mulai berlari kecil.')
                ->assertSee('Dapat menyusun tiga balok menjadi menara.');

            $this->keluar($browser);

            // 3. Admin melihat penilaian di seluruh kelompok.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/laporan-perkembangan')
                ->waitForText('Rafi Ahmad Wijaya');
        });
    }
}
