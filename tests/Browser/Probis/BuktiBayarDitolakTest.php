<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;

/**
 * Probis 11: bukti pembayaran ditolak lalu diunggah ulang.
 * Admin (terbitkan tagihan) -> Orang tua (unggah bukti buram) -> Admin (tolak
 * dengan alasan) -> Orang tua (membaca alasan, unggah ulang) -> Admin
 * (verifikasi) -> Orang tua (Lunas).
 */
class BuktiBayarDitolakTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        // Data awal: pendaftaran Rafi sudah disetujui, tagihan belum terbit.
        DB::table('pembayaran')->delete();
        DB::table('tagihan')->delete();
    }

    public function test_bukti_ditolak_diunggah_ulang_lalu_lunas(): void
    {
        $buram = $this->berkasGambar('bukti-buram.png');
        $jelas = $this->berkasGambar('bukti-jelas.png');

        $this->browse(function (Browser $browser) use ($buram, $jelas) {
            // 1. Admin menerbitkan tagihan untuk pendaftaran Rafi (id 2).
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/tagihan')
                ->waitFor('#terbitkan-tagihan-2')
                ->click('#terbitkan-tagihan-2')
                ->waitFor('button[wire\\:click="terbitkan"]')
                ->click('button[wire\\:click="terbitkan"]')
                ->waitForText('Tagihan berhasil diterbitkan');
            $this->keluar($browser);

            // 2. Orang tua mengunggah bukti yang kurang jelas.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/tagihan')
                ->waitFor('[id^="unggah-bukti-"]')
                ->click('[id^="unggah-bukti-"]')
                ->waitFor('#buktiPembayaran')
                ->attach('#buktiPembayaran', $buram)
                ->pause(1500)
                ->click('button[wire\\:target="unggahBukti"][type="submit"]')
                ->waitForText('Bukti pembayaran berhasil diunggah');
            $this->keluar($browser);

            // 3. Admin menolak bukti dengan alasan.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/tagihan')
                ->waitFor('[id^="tolak-pembayaran-"]')
                ->click('[id^="tolak-pembayaran-"]')
                ->waitFor('#rejectingCatatan')
                ->type('#rejectingCatatan', 'Bukti buram, nominal tidak terbaca. Mohon unggah ulang.')
                ->click('button[wire\\:target="tolakPembayaran"][type="submit"]')
                ->waitUntilMissing('#rejectingCatatan');
            $this->keluar($browser);

            // 4. Orang tua membaca alasan penolakan dan mengunggah ulang.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/tagihan')
                ->waitForText('Bukti ditolak')
                ->assertSee('Bukti buram, nominal tidak terbaca. Mohon unggah ulang.')
                ->click('[id^="unggah-bukti-"]')
                ->waitFor('#buktiPembayaran')
                ->attach('#buktiPembayaran', $jelas)
                ->pause(1500)
                ->click('button[wire\\:target="unggahBukti"][type="submit"]')
                ->waitForText('Bukti pembayaran berhasil diunggah');
            $this->keluar($browser);

            // 5. Admin memverifikasi bukti yang baru; tagihan Lunas.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/tagihan')
                ->waitFor('[id^="verifikasi-pembayaran-"]')
                ->click('[id^="verifikasi-pembayaran-"]')
                ->waitFor('button[wire\\:target="verifikasiPembayaran"][type="submit"]')
                ->click('button[wire\\:target="verifikasiPembayaran"][type="submit"]')
                ->waitForText('Pembayaran berhasil diverifikasi');
            $this->keluar($browser);

            // 6. Orang tua melihat tagihan Lunas.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/tagihan')
                ->waitForText('Lunas')
                ->assertDontSee('Bukti ditolak');
        });
    }
}
