<?php

namespace Tests\Browser\Probis;

use App\Models\MenuMakan;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 14: admin merevisi dan menarik konten.
 * Pengumuman diubah lalu dihapus; menu makan diubah lalu dihapus; jadwal
 * kegiatan dibuat, diubah, lalu dihapus. Orang tua melihat perubahannya.
 */
class KelolaKontenTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    public function test_admin_mengubah_dan_menghapus_konten_terlihat_oleh_orang_tua(): void
    {
        $sarapan = MenuMakan::whereDate('tanggal', today())->where('waktu_makan', 'sarapan')->firstOrFail();
        $camilan = MenuMakan::whereDate('tanggal', today())->where('waktu_makan', 'camilan')->firstOrFail();

        $this->browse(function (Browser $browser) use ($sarapan, $camilan) {
            $this->masuk($browser, 'admin@titipanak.test');

            // 1. Pengumuman: judul direvisi.
            $browser->visit('/admin/pengumuman')
                ->waitFor('a[href$="/pengumuman/4/ubah"]')
                ->click('a[href$="/pengumuman/4/ubah"]')
                ->waitFor('#judul')
                ->type('#judul', 'Jadwal Imunisasi Bulanan (Diundur ke Pekan Depan)')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('(Diundur ke Pekan Depan)');

            // 2. Pengumuman lain ditarik (dihapus).
            $browser->visit('/admin/pengumuman')
                ->waitFor('button[wire\\:click="konfirmasiHapus(3)"]')
                ->click('button[wire\\:click="konfirmasiHapus(3)"]')
                ->waitFor('button[wire\\:click="hapus"]')
                ->click('button[wire\\:click="hapus"]')
                ->waitUntilMissingText('Libur Nasional');

            // 3. Menu sarapan hari ini diganti.
            $browser->visit('/admin/menu-makan')
                ->waitFor('a[href$="/menu-makan/'.$sarapan->id.'/ubah"]')
                ->click('a[href$="/menu-makan/'.$sarapan->id.'/ubah"]')
                ->waitFor('#nama_menu')
                ->type('#nama_menu', 'Bubur kacang hijau hangat')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Menu makan berhasil diperbarui');

            // 4. Menu camilan hari ini dibatalkan.
            $browser->visit('/admin/menu-makan')
                ->waitFor('button[wire\\:click="konfirmasiHapus('.$camilan->id.')"]')
                ->click('button[wire\\:click="konfirmasiHapus('.$camilan->id.')"]')
                ->waitFor('button[wire\\:click="hapus"]')
                ->click('button[wire\\:click="hapus"]')
                ->waitForText('Menu makan berhasil dihapus');

            // 5. Jadwal kegiatan: dibuat, diubah namanya, lalu dihapus.
            $browser->visit('/admin/jadwal-kegiatan/buat')
                ->waitFor('#nama_kegiatan')
                ->click('label:has(input[wire\\:model\\.live="kelompok_usia_id"][value="2"])')
                ->type('#nama_kegiatan', 'Bermain pasir kinetik')
                ->click('label:has(input[wire\\:model\\.live="jenis_kegiatan"][value="bermain"])')
                ->click('label:has(input[wire\\:model\\.live="hari"][value="'.now()->dayOfWeekIso.'"])');
            $this->isiNilai($browser, '#jam_mulai', '09:00');
            $this->isiNilai($browser, '#jam_selesai', '10:00');
            $browser->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Jadwal kegiatan berhasil dibuat');

            $browser->visit('/admin/jadwal-kegiatan')
                ->waitFor('a[href*="/jadwal-kegiatan/"][href$="/ubah"]')
                ->click('a[href*="/jadwal-kegiatan/"][href$="/ubah"]')
                ->waitFor('#nama_kegiatan')
                ->type('#nama_kegiatan', 'Bermain pasir dan air')
                ->pause(1200)
                ->press('Simpan perubahan')
                ->waitForText('Jadwal kegiatan berhasil diubah', 10);
            $this->keluar($browser);

            // 6. Orang tua melihat hasilnya.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/pengumuman')
                ->waitForText('Diundur ke Pekan Depan')
                ->assertDontSee('Libur Nasional');
            $browser->visit('/orang-tua/kabar-hari-ini')
                ->waitForText('Bubur kacang hijau hangat')
                ->assertDontSee('Biskuit dan susu');
            $browser->visit('/orang-tua/jadwal-anak')
                ->waitForText('Bermain pasir dan air');
            $this->keluar($browser);

            // 7. Admin menghapus jadwal kegiatan itu; orang tua tidak melihatnya lagi.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/jadwal-kegiatan')
                ->waitFor('button[wire\\:click^="konfirmasiHapus("]')
                ->click('button[wire\\:click^="konfirmasiHapus("]')
                ->waitFor('button[wire\\:click="hapus"]')
                ->click('button[wire\\:click="hapus"]')
                ->waitForText('Kegiatan berhasil dihapus');
            $this->keluar($browser);

            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/jadwal-anak')
                ->pause(1500)
                ->assertDontSee('Bermain pasir dan air');
        });
    }
}
