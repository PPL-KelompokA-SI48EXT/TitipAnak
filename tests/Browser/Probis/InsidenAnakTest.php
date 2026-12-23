<?php

namespace Tests\Browser\Probis;

use App\Models\JadwalShift;
use App\Models\User;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 4: anak terjatuh saat bermain.
 * Pengasuh (catat insiden) -> Orang tua (membaca kabar insiden) ->
 * Admin (meninjau laporan).
 */
class InsidenAnakTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);

        JadwalShift::create([
            'pengasuh_id' => User::where('email', 'pengasuh2@titipanak.test')->value('id'),
            'kelompok_usia_id' => 2,
            'hari' => now()->dayOfWeekIso,
            'jam_mulai' => '06:00',
            'jam_selesai' => '20:00',
        ]);
    }

    public function test_insiden_dari_pencatatan_pengasuh_sampai_ditinjau_admin(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Anak datang pagi; pengasuh melakukan check-in.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria.')
                ->press('Simpan check-in')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat');

            // 1b. Anak terjatuh; pengasuh mengirim kabar insiden ke orang tua.
            $browser->visit('/pengasuh/kirim-kabar-anak')
                ->waitFor('#kabar-anak')
                ->select('#kabar-anak', '2')
                ->select('#kabar-jenis', 'insiden')
                ->waitFor('#kabar-kondisi')
                ->type('#kabar-judul', 'Anak terjatuh di area bermain')
                ->type('#kabar-kondisi', 'Anak menangis sebentar, lalu tenang.')
                ->type('#kabar-catatan', 'Rafi terpeleset saat berlari dan lututnya lecet.')
                ->type('#kabar-tindakan', 'Lutut dibersihkan dan diberi plester.')
                ->click('form[wire\\:submit="kirim"] button[type="submit"]')
                ->waitForText('Kabar sudah dikirim ke orang tua Rafi Ahmad Wijaya');

            // 1c. Insiden tercatat di daftar laporan insiden pengasuh.
            $browser->visit('/pengasuh/laporan-insiden')
                ->waitForText('Anak terjatuh di area bermain');

            $this->keluar($browser);

            // 2. Orang tua membaca laporan insiden anaknya.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/kabar-hari-ini')
                ->waitForText('Anak terjatuh di area bermain')
                ->assertSee('Rafi');

            $this->keluar($browser);

            // 3. Admin meninjau laporan insiden, lalu menghapusnya (kabar ke orang tua dilepas, tidak error).
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/laporan-insiden')
                ->waitForText('Anak terjatuh di area bermain')
                ->assertSee('Rafi Ahmad Wijaya')
                ->click('button[wire\\:click^="konfirmasiHapus("]')
                ->waitFor('button[wire\\:click="hapusInsiden"]')
                ->click('button[wire\\:click="hapusInsiden"]')
                ->waitForText('berhasil dihapus');
            $browser->visit('/admin/laporan-insiden')
                ->pause(1500)
                ->assertDontSee('Anak terjatuh di area bermain');
        });
    }
}
