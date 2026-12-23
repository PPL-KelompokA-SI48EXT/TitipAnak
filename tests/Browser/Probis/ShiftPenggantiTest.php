<?php

namespace Tests\Browser\Probis;

use App\Models\JadwalShift;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 17: shift diubah dan pengasuh pengganti ditugaskan.
 * Admin (ubah jam shift, tugaskan pengganti hari ini) -> Pengasuh asli
 * (tidak lagi melihat anak) -> Pengasuh pengganti (check-in anak).
 */
class ShiftPenggantiTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
    }

    public function test_admin_mengubah_shift_dan_menugaskan_pengganti(): void
    {
        $shift = JadwalShift::firstOrFail();
        $pengganti = \App\Models\User::where('email', 'pengasuh3@titipanak.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($shift, $pengganti) {
            // 1. Admin mengubah jam shift pengasuh.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/jadwal-shift/'.$shift->id.'/ubah')
                ->waitFor('#jam_mulai');
            $this->isiNilai($browser, '#jam_mulai', '05:30');
            $browser->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Jadwal shift berhasil diubah');

            // 2. Pengasuh berhalangan: admin menugaskan pengganti untuk hari ini.
            $browser->visit('/admin/jadwal-shift/'.$shift->id.'/ganti/'.now()->toDateString())
                ->waitFor('#pengasuh-pengganti')
                ->select('#pengasuh-pengganti', (string) $pengganti->id)
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('sudah diperbarui');
            $this->keluar($browser);

            // 3. Pengasuh asli tidak lagi melihat anak hari ini.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/presensi')
                ->pause(1500)
                ->assertDontSee('Rafi Ahmad Wijaya');
            $this->keluar($browser);

            // 4. Pengasuh pengganti melihat anak dan melakukan check-in.
            $this->masuk($browser, 'pengasuh3@titipanak.test');
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria.')
                ->press('Simpan check-in')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat');
        });
    }
}
