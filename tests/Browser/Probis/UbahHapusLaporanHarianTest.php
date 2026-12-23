<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 10: foto laporan harian diganti dan dihapus, laporan dihapus.
 * Pengasuh (buat dengan foto, ganti foto, hapus foto) -> Orang tua
 * (membaca laporan tanpa foto) -> Pengasuh (hapus laporan) -> Orang tua (kosong).
 */
class UbahHapusLaporanHarianTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
    }

    public function test_foto_laporan_harian_diganti_dihapus_lalu_laporan_dihapus(): void
    {
        $foto1 = $this->berkasGambar('foto-1.png');
        $foto2 = $this->berkasGambar('foto-2.png');

        $this->browse(function (Browser $browser) use ($foto1, $foto2) {
            // 1. Pengasuh check-in anak, lalu membuat laporan dengan satu foto.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria.')
                ->press('Simpan check-in')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat');

            $browser->visit('/pengasuh/laporan-harian')
                ->waitFor('button[wire\\:click^="bukaForm("]')
                ->click('button[wire\\:click^="bukaForm("]')
                ->waitFor('#status_makan')
                ->select('#status_makan', 'sebagian')
                ->select('#suasana_hati', 'tenang')
                ->type('#catatan_aktivitas', 'Mewarnai gambar hewan.')
                ->attach('#fotoBaru', $foto1)
                ->pause(2000)
                ->click('form[wire\\:submit="simpanLaporan"] button[type="submit"]')
                ->waitForText('berhasil disimpan');

            // 1b. Pengasuh merevisi isi laporan yang sudah ada.
            $browser->waitFor('button[wire\\:click^="bukaForm("]')
                ->click('button[wire\\:click^="bukaForm("]')
                ->waitFor('#catatan_aktivitas')
                ->type('#catatan_aktivitas', 'Mewarnai gambar hewan dan menyusun puzzle.')
                ->click('form[wire\\:submit="simpanLaporan"] button[type="submit"]')
                ->waitForText('berhasil diperbarui');

            // 2. Pengasuh mengganti foto dengan yang baru.
            $browser->waitFor('button[wire\\:click^="bukaForm("]')
                ->click('button[wire\\:click^="bukaForm("]')
                ->waitFor('button[wire\\:click^="mulaiGantiFoto("]')
                ->click('button[wire\\:click^="mulaiGantiFoto("]')
                ->waitFor('input[wire\\:model="filePengganti"]')
                ->attach('input[wire\\:model="filePengganti"]', $foto2)
                ->pause(2000)
                ->type('input[wire\\:model="keteranganPengganti"]', 'Foto puzzle')
                ->click('button[wire\\:click="simpanGantiFoto"]')
                ->waitForText('Foto kegiatan berhasil diperbarui');

            // 3. Pengasuh menghapus foto yang salah unggah.
            $browser->waitFor('button[wire\\:click^="hapusLampiran("]')
                ->click('button[wire\\:click^="hapusLampiran("]')
                ->waitForText('Foto kegiatan berhasil dihapus')
                ->click('button[wire\\:click="batalForm"][aria-label="Tutup"]')
                ->pause(500);

            $this->keluar($browser);

            // 4. Orang tua membaca laporan tanpa foto dan tidak ada foto lagi.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/laporan-anak')
                ->waitForText('Mewarnai gambar hewan dan menyusun puzzle.')
                ->assertMissing('button[wire\\:click^="bukaFoto("]');
            $this->keluar($browser);

            // 5. Pengasuh menghapus laporan harian lewat dialog konfirmasi.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/laporan-harian')
                ->waitFor('button[wire\\:click^="konfirmasiHapus("]')
                ->click('button[wire\\:click^="konfirmasiHapus("]')
                ->waitFor('button[wire\\:click="hapusLaporan"]')
                ->click('button[wire\\:click="hapusLaporan"]')
                ->waitForText('berhasil dihapus');
            $this->keluar($browser);

            // 6. Orang tua tidak lagi melihat laporan itu.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/laporan-anak')
                ->pause(1500)
                ->assertDontSee('Mewarnai gambar hewan dan menyusun puzzle.');
        });
    }
}
