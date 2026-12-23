<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 21: pengasuh mencatat insiden lalu menambah tindakan.
 * Pengasuh (catat insiden di halaman Laporan Insiden, ubah tindakan) ->
 * Admin (melihat versi terbaru).
 */
class InsidenDanCatatanPengasuhTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
    }

    public function test_pengasuh_mencatat_dan_memperbarui_insiden(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/laporan-insiden')
                ->waitFor('button[wire\\:click="mulaiBuat"]')
                ->click('button[wire\\:click="mulaiBuat"]')
                ->waitFor('#judul')
                ->select('#anak_id', '2')
                ->type('#judul', 'Anak demam ringan')
                ->type('#deskripsi', 'Suhu 37,8 derajat setelah tidur siang.')
                ->type('#tindakan', 'Dikompres dan diberi minum.')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('berhasil dicatat');

            // Informasi tambahan: orang tua sudah dihubungi.
            $browser->waitFor('button[wire\\:click^="mulaiUbah("]')
                ->click('button[wire\\:click^="mulaiUbah("]')
                ->waitFor('#tindakan')
                ->type('#tindakan', 'Dikompres, diberi minum, dan orang tua sudah dihubungi.')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('berhasil diperbarui');
            $this->keluar($browser);

            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/laporan-insiden')
                ->waitForText('Anak demam ringan')
                ->assertSee('orang tua sudah dihubungi');
        });
    }
}
