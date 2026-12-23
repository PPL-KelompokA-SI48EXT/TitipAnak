<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 5: pengumuman dari admin sampai dibaca pengasuh dan orang tua.
 * Admin (tulis draf, lalu terbitkan) -> Pengasuh dan Orang Tua (membaca).
 */
class PengumumanTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    public function test_pengumuman_dari_draf_admin_sampai_dibaca_pengasuh_dan_orang_tua(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Admin menulis pengumuman sebagai draf: belum terlihat oleh pengguna lain.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/pengumuman/buat')
                ->waitFor('#judul')
                ->type('#judul', 'Libur Tahun Baru 1 Januari')
                ->type('#isi', 'Daycare tutup pada 1 Januari 2027 dan buka kembali 2 Januari.')
                ->select('#status', 'draf')
                ->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Pengumuman berhasil dibuat');

            $this->keluar($browser);

            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/pengumuman')
                ->waitForText('Pengumuman')
                ->assertDontSee('Libur Tahun Baru 1 Januari');

            $this->keluar($browser);

            // 2. Admin menerbitkan pengumuman (membuat versi terbit).
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/pengumuman/buat')
                ->waitFor('#judul')
                ->type('#judul', 'Jadwal Imunisasi Januari')
                ->type('#isi', 'Imunisasi bersama puskesmas pada Sabtu pertama bulan Januari.')
                ->select('#status', 'terbit')
                ->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Pengumuman berhasil dibuat');

            $this->keluar($browser);

            // 3. Pengasuh dan orang tua membaca pengumuman yang terbit.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/pengumuman')
                ->waitForText('Jadwal Imunisasi Januari')
                ->assertDontSee('Libur Tahun Baru 1 Januari');

            $this->keluar($browser);

            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/pengumuman')
                ->waitForText('Jadwal Imunisasi Januari')
                ->assertDontSee('Libur Tahun Baru 1 Januari');
        });
    }
}
