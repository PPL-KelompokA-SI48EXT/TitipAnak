<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 13: penjemput yang tidak dikenal tidak boleh membawa anak pulang.
 * Pengasuh (check-in, check-out ditolak untuk orang asing, lalu check-out ke
 * penjemput terdaftar).
 */
class PenjemputTidakCocokTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
    }

    public function test_penjemput_asing_ditolak_penjemput_terdaftar_diterima(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria.')
                ->press('Simpan check-in')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat');

            // 1. Orang asing mengaku menjemput: tidak ada di daftar maupun izin.
            $browser->click('button[aria-label="Check-out Rafi Ahmad Wijaya"]')
                ->waitFor('label:has(input[value="lain"])')
                ->click('label:has(input[value="lain"])')
                ->waitFor('#nama_penjemput')
                ->type('#nama_penjemput', 'Orang Tidak Dikenal')
                ->pause(500)
                ->press('Simpan check-out')
                ->waitForText('Penjemput tidak cocok dengan Penjemput Terdaftar atau izin penjemputan anak ini')
                ->assertDontSee('berhasil dicatat. Dijemput');

            // 2. Anak tetap di daycare: tidak ada catatan pulang.
            $browser->click('button[wire\\:click="batal"]')
                ->pause(800)
                ->assertPresent('button[aria-label="Check-out Rafi Ahmad Wijaya"]');

            // 3. Penjemput terdaftar datang: check-out berhasil.
            $browser->click('button[aria-label="Check-out Rafi Ahmad Wijaya"]')
                ->waitFor('label:has(input[wire\\:model\\.live="penjemput"])')
                ->click('label:has(input[wire\\:model\\.live="penjemput"])')
                ->pause(800)
                ->press('Simpan check-out')
                ->waitForText('Check-out Rafi Ahmad Wijaya berhasil dicatat');
        });
    }
}
