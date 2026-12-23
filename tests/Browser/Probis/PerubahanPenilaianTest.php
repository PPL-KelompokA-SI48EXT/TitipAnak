<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 9: penilaian bulanan sampai diunduh dan dihapus.
 * Pengasuh (buat) -> Orang tua (baca dan unduh PDF rapor) -> Admin (hapus)
 * -> Orang tua (tidak ada lagi).
 */
class PerubahanPenilaianTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
        $this->bersihkanUnduhan();
    }

    private function isiPenilaian(Browser $browser, string $umum): void
    {
        $browser->waitFor('#catatan_motorik')
            ->type('#catatan_motorik', 'Sudah berjalan stabil dan mulai berlari kecil.')
            ->type('#catatan_bahasa', 'Mengucapkan sekitar sepuluh kata sederhana.')
            ->type('#catatan_sosial', 'Mau bermain bergantian dengan teman.')
            ->type('#catatan_kognitif', 'Dapat menyusun tiga balok menjadi menara.')
            ->type('#catatan_umum', $umum)
            ->click('form[wire\\:submit="simpanPenilaian"] button[type="submit"]')
            ->waitForText('berhasil');
    }

    public function test_penilaian_dibuat_diunduh_dan_dihapus(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Pengasuh membuat penilaian.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/penilaian-bulanan')
                ->waitFor('button[wire\\:click^="bukaForm("]')
                ->click('button[wire\\:click^="bukaForm("]');
            $this->isiPenilaian($browser, 'Perkembangan sesuai usia.');
            $this->keluar($browser);

            // 2. Orang tua membaca dan mengunduh PDF rapor.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/laporan-perkembangan')
                ->waitForText('Perkembangan sesuai usia.')
                ->click('a[href*="/unduh"]');
            $pdf = $this->tungguUnduhan('pdf');
            $this->assertStringStartsWith('%PDF', (string) file_get_contents($pdf));
            $this->assertStringContainsString('Rapor', basename($pdf));
            $this->keluar($browser);

            // 2b. Pengasuh merevisi penilaian yang sudah ada.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/penilaian-bulanan')
                ->waitFor('button[wire\\:click^="bukaForm("]')
                ->click('button[wire\\:click^="bukaForm("]')
                ->waitFor('#catatan_umum')
                ->type('#catatan_umum', 'Perkembangan sangat baik setelah direvisi.')
                ->click('form[wire\\:submit="simpanPenilaian"] button[type="submit"]')
                ->waitForText('berhasil diperbarui');
            $this->keluar($browser);

            // 2c. Orang tua membaca versi revisi.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/laporan-perkembangan')
                ->waitForText('Perkembangan sangat baik setelah direvisi.');
            $this->keluar($browser);

            // 3. Admin menghapus penilaian lewat dialog konfirmasi.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/laporan-perkembangan')
                ->waitFor('button[wire\\:click^="konfirmasiHapus("]')
                ->click('button[wire\\:click^="konfirmasiHapus("]')
                ->waitFor('button[wire\\:click="hapusPenilaian"]')
                ->click('button[wire\\:click="hapusPenilaian"]')
                ->waitForText('berhasil');
            $this->keluar($browser);

            // 4. Orang tua tidak lagi melihat penilaian itu.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/laporan-perkembangan')
                ->pause(1500)
                ->assertDontSee('Perkembangan sangat baik setelah direvisi.');
        });
    }
}
