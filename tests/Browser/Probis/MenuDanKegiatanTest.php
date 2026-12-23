<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 6: menu makan dan jadwal kegiatan harian.
 * Admin (menu hari ini, kegiatan untuk kelompok Batita) -> Pengasuh (menu
 * dan kegiatan hari ini) -> Orang tua (menu dan jadwal anak).
 */
class MenuDanKegiatanTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();

        // Data awal: menu hari ini belum diisi.
        \App\Models\MenuMakan::whereDate('tanggal', today())->delete();
    }

    public function test_menu_makan_dan_jadwal_kegiatan_dari_admin_sampai_orang_tua(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Admin menambahkan menu makan siang hari ini.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/menu-makan/buat')
                ->waitFor('#nama_menu')
                ->select('#waktu_makan', 'makan_siang');
            $this->isiNilai($browser, '#tanggal', now()->toDateString());
            $browser->type('#nama_menu', 'Bubur ayam sayur bayam')
                ->type('#deskripsi', 'Tanpa kacang, cocok untuk balita.')
                ->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Menu makan berhasil ditambahkan');

            // 2. Admin membuat jadwal kegiatan untuk kelompok Batita.
            $browser->visit('/admin/jadwal-kegiatan/buat')
                ->waitFor('#nama_kegiatan')
                ->click('label:has(input[wire\\:model\\.live="kelompok_usia_id"][value="2"])')
                ->type('#nama_kegiatan', 'Bermain balok warna')
                ->click('label:has(input[wire\\:model\\.live="jenis_kegiatan"][value="bermain"])')
                ->click('label:has(input[wire\\:model\\.live="hari"][value="'.now()->dayOfWeekIso.'"])');
            $this->isiNilai($browser, '#jam_mulai', '09:00');
            $this->isiNilai($browser, '#jam_selesai', '10:00');
            $browser->type('#catatan', 'Siapkan balok kayu ukuran besar.')
                ->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Jadwal kegiatan berhasil dibuat');

            $this->keluar($browser);

            // 3. Pengasuh melihat menu dan kegiatan hari ini.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/menu-makan-hari-ini')
                ->waitForText('Bubur ayam sayur bayam');
            $browser->visit('/pengasuh/jadwal-kegiatan')
                ->waitForText('Bermain balok warna');

            $this->keluar($browser);

            // 4. Orang tua melihat menu di Kabar Hari Ini dan kegiatan di Jadwal Anak.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/kabar-hari-ini')
                ->waitForText('Bubur ayam sayur bayam');
            $browser->visit('/orang-tua/jadwal-anak')
                ->waitForText('Bermain balok warna');
        });
    }
}
