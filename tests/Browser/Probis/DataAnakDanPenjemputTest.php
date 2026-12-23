<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 16: orang tua memperbarui catatan kesehatan dan daftar penjemput.
 * Orang tua (ubah catatan kesehatan, ubah dan nonaktifkan penjemput) ->
 * Pengasuh (melihat catatan terbaru, check-out hanya ke penjemput aktif).
 */
class DataAnakDanPenjemputTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
    }

    public function test_catatan_kesehatan_dan_penjemput_diperbarui_orang_tua(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Orang tua memperbarui alergi anak.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/anak/2/catatan-kesehatan/ubah')
                ->waitFor('#alergi')
                ->type('#alergi', 'Alergi udang dan kacang tanah.')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('berhasil diperbarui');

            // 2. Mengubah nomor HP penjemput Andi Wijaya.
            $browser->visit('/orang-tua/penjemput')
                ->waitFor('button[wire\\:click="edit(3)"]')
                ->click('button[wire\\:click="edit(3)"]')
                ->waitFor('#no_hp')
                ->type('#no_hp', '081200099988')
                ->click('form[wire\\:submit="perbarui"] button[type="submit"]')
                ->waitForText('Penjemput berhasil diperbarui');

            // 3. Menonaktifkan penjemput Andi Wijaya.
            $browser->click('#hapus-penjemput-3')
                ->waitFor('button[wire\\:click="hapus"]')
                ->click('button[wire\\:click="hapus"]')
                ->waitForText('Penjemput berhasil dinonaktifkan');
            $this->keluar($browser);

            // 4. Pengasuh melihat catatan kesehatan terbaru anak.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/catatan-kesehatan')
                ->waitForText('Rafi Ahmad Wijaya')
                ->clickLink('Lihat rincian')
                ->waitForText('Alergi udang dan kacang tanah.');

            // 5. Saat check-out hanya penjemput aktif yang ditawarkan.
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria.')
                ->press('Simpan check-in')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat')
                ->click('button[aria-label="Check-out Rafi Ahmad Wijaya"]')
                ->waitForText('Hartini Wijaya')
                ->assertDontSee('Andi Wijaya (Ayah)');
        });
    }
}
