<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 19: master data kelompok usia dan paket layanan.
 * Admin (tambah kelompok, kecilkan kapasitas, persetujuan ditolak karena
 * penuh, setujui ke kelompok lain, nonaktifkan paket) -> Orang tua (paket
 * nonaktif tidak terlihat).
 */
class MasterDataTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    public function test_kapasitas_kelompok_dan_paket_nonaktif(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masuk($browser, 'admin@titipanak.test');

            // 1. Admin menambah kelompok usia baru.
            $browser->visit('/admin/kelompok-usia/buat')
                ->waitFor('#nama')
                ->type('#nama', 'Bayi Mini')
                ->type('#usia_min_bulan', '0')
                ->type('#usia_maks_bulan', '2')
                ->type('#kapasitas', '5')
                ->type('#deskripsi', 'Bayi baru lahir sampai dua bulan.')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Kelompok usia berhasil ditambahkan');

            // 2. Kapasitas kelompok Batita diperkecil menjadi 1 (sudah terisi Rafi).
            $browser->visit('/admin/kelompok-usia/2/ubah')
                ->waitFor('#kapasitas')
                ->type('#kapasitas', '1')
                ->click('form[wire\\:submit="update"] button[type="submit"]')
                ->waitForLocation('/admin/kelompok-usia')
                ->assertSee('1 anak');

            // 3. Di formulir persetujuan Zidan (20 bulan), Batita yang penuh tidak bisa dipilih.
            $browser->visit('/admin/pendaftaran/6')
                ->waitFor('#kelompok_usia_id');
            $this->assertTrue($browser->script("return document.querySelector('#kelompok_usia_id option[value=\"2\"]').disabled;")[0]);

            // 4. Admin menaikkan kapasitas Batita menjadi 5, lalu persetujuan berhasil.
            $browser->visit('/admin/kelompok-usia/2/ubah')
                ->waitFor('#kapasitas')
                ->type('#kapasitas', '5')
                ->click('form[wire\\:submit="update"] button[type="submit"]')
                ->waitForLocation('/admin/kelompok-usia');
            $browser->visit('/admin/pendaftaran/6')
                ->waitFor('#kelompok_usia_id')
                ->select('#kelompok_usia_id', '2')
                ->click('form[wire\\:submit="setujui"] button[type="submit"]')
                ->waitForText('Anak sekarang aktif di kelompok Batita');

            // 5. Admin menonaktifkan paket Half Day Pagi.
            $browser->visit('/admin/paket-layanan')
                ->waitFor('button[wire\\:click="toggleAktif(2)"]')
                ->click('button[wire\\:click="toggleAktif(2)"]')
                ->pause(1500);
            $this->keluar($browser);

            // 6. Orang tua tidak melihat paket nonaktif, paket lain tetap ada.
            $this->masuk($browser, 'ortu3@titipanak.test');
            $browser->visit('/orang-tua/paket-layanan')
                ->waitForText('Full Day')
                ->assertDontSee('Half Day Pagi');
        });
    }
}
