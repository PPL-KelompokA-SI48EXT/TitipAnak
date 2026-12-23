<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 12: orang tua membatalkan sesuatu yang tidak jadi dipakai.
 * Menghapus pendaftaran Draft, lalu mengajukan izin penjemputan, membatalkan,
 * dan menghapusnya.
 */
class HapusDrafDanBatalIzinTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    public function test_orang_tua_menghapus_draf_dan_membatalkan_izin(): void
    {
        $ktp = $this->berkasGambar('ktp-dewi.png');

        $this->browse(function (Browser $browser) use ($ktp) {
            // 1. Orang tua 1 punya pendaftaran Draft untuk Naufal; ia batal mendaftar.
            $this->masuk($browser, 'ortu1@titipanak.test');
            $browser->visit('/orang-tua/pendaftaran')
                ->waitForText('Naufal Hakim Santoso')
                ->click('button[wire\\:click^="konfirmasiHapus("]')
                ->waitFor('button[wire\\:click="hapus"]')
                ->click('button[wire\\:click="hapus"]')
                ->waitForText('Pendaftaran Draft berhasil dihapus')
                ->assertDontSee('Naufal Hakim Santoso');
            $this->keluar($browser);

            // 2. Orang tua 2 mengajukan izin penjemputan.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/izin-penjemputan')
                ->waitFor('button[wire\\:click="bukaForm"]')
                ->click('button[wire\\:click="bukaForm"]')
                ->waitFor('#nama_penjemput')
                ->select('#anak_id', '2')
                ->type('#nama_penjemput', 'Dewi Lestari')
                ->type('#alasan', 'Kakak sepupu menjemput hari ini.')
                ->attach('#foto_identitas', $ktp)
                ->pause(1500)
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Izin penjemputan berhasil diajukan');

            // 3. Rencana berubah: izin dibatalkan.
            $browser->click('button[wire\\:click^="bukaKonfirmasi("]')
                ->waitFor('button[wire\\:click="jalankanKonfirmasi"]')
                ->click('button[wire\\:click="jalankanKonfirmasi"]')
                ->waitForText('Izin penjemputan dibatalkan');

            // 4. Izin yang sudah dibatalkan dihapus dari daftar.
            $browser->waitFor('button[wire\\:click$="\'hapus\')"]')
                ->click('button[wire\\:click$="\'hapus\')"]')
                ->waitFor('button[wire\\:click="jalankanKonfirmasi"]')
                ->click('button[wire\\:click="jalankanKonfirmasi"]')
                ->waitForText('Izin penjemputan dihapus')
                ->assertDontSee('Dewi Lestari');
        });
    }
}
