<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 23: orang tua memakai ponsel (layar 390 x 844).
 * Daftar akun dan beberapa halaman utama tidak boleh meluber ke samping.
 */
class TampilanPonselTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    private function tanpaLuberHorizontal(Browser $browser, string $halaman): void
    {
        $meluber = $browser->script('return document.documentElement.scrollWidth - window.innerWidth;')[0];
        $this->assertLessThanOrEqual(1, $meluber, "Halaman {$halaman} meluber {$meluber}px ke samping di layar ponsel.");
    }

    public function test_alur_orang_tua_di_layar_ponsel(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(390, 844);

            // 1. Halaman publik muat di layar ponsel.
            foreach (['/login', '/register'] as $halaman) {
                $browser->visit($halaman)->waitFor('form');
                $this->tanpaLuberHorizontal($browser, $halaman);
            }

            // 2. Orang tua baru mendaftar lewat ponsel.
            $browser->visit('/register')
                ->type('#nama', 'Sari Wulandari')
                ->type('#no_hp', '081377700011')
                ->type('#pekerjaan', 'Wiraswasta')
                ->type('#kontak_darurat', 'Hadi 081377700022')
                ->type('#alamat', 'Jl. Dahlia No. 2, Bandung')
                ->type('#email', 'sari.wulandari@contoh.test')
                ->type('#password', 'rahasia123')
                ->type('#password_confirmation', 'rahasia123')
                ->press('Daftar Akun')
                ->waitForLocation('/dashboard')
                ->assertSee('Sari Wulandari');
            $this->tanpaLuberHorizontal($browser, '/dashboard (orang tua baru)');

            // 3. Memilih paket dan membuat pendaftaran lewat ponsel.
            $browser->visit('/orang-tua/pendaftaran/buat')
                ->waitForText('Full Day')
                ->click('input[type="radio"][wire\\:model="paket_layanan_id"][value="1"]')
                ->press('Simpan')
                ->waitForText('Pendaftaran disimpan sebagai Draft');
            $this->tanpaLuberHorizontal($browser, '/orang-tua/pendaftaran');
            $this->keluar($browser);

            // 4. Orang tua dengan anak aktif membuka halaman harian di ponsel.
            foreach (['/dashboard', '/orang-tua/kabar-hari-ini', '/orang-tua/laporan-anak', '/orang-tua/jadwal-anak', '/orang-tua/tagihan', '/orang-tua/penjemput'] as $halaman) {
                $browser->visit($halaman)->pause(1200);
                $this->tanpaLuberHorizontal($browser, $halaman);
            }
        });
    }
}
