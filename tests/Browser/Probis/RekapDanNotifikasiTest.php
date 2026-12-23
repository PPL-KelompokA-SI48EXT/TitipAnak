<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 22: kabar anak sampai notifikasi dan rekap kehadiran.
 * Pengasuh (check-in, kirim kabar aktivitas) -> Orang tua (membuka
 * notifikasi) -> Admin (rekap kehadiran, koreksi lewat hapus dengan alasan).
 */
class RekapDanNotifikasiTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
        $this->shiftHariIni();
    }

    public function test_kabar_masuk_notifikasi_dan_rekap_kehadiran_admin(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Pengasuh check-in lalu mengirim kabar aktivitas.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria.')
                ->press('Simpan check-in')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat');

            $browser->visit('/pengasuh/kirim-kabar-anak')
                ->waitFor('#kabar-anak')
                ->select('#kabar-anak', '2')
                ->type('#kabar-judul', 'Sedang bermain balok warna')
                ->click('form[wire\\:submit="kirim"] button[type="submit"]')
                ->waitForText('Kabar sudah dikirim ke orang tua Rafi Ahmad Wijaya');
            $this->keluar($browser);

            // 2. Orang tua membuka notifikasi dan membaca kabar.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/dashboard')
                ->waitFor('button[aria-label^="Notifikasi kabar anak"]')
                ->click('button[aria-label^="Notifikasi kabar anak"]')
                ->waitForText('Sedang bermain balok warna')
                ->click('button[wire\\:click^="buka("]')
                ->pause(2000)
                ->waitForText('Kabar Rafi Ahmad Wijaya dari Pengasuh');
            $this->keluar($browser);

            // 3. Admin melihat rekap kehadiran, mencari anak, lalu mengoreksi catatan salah.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/kehadiran')
                ->waitFor('input[type="search"]')
                ->type('input[type="search"]', 'Rafi')
                ->waitForText('Rafi Ahmad Wijaya')
                ->waitFor('button[wire\\:click^="konfirmasiHapus("]')
                ->click('button[wire\\:click^="konfirmasiHapus("]')
                ->waitFor('#alasan')
                ->type('#alasan', 'Salah memilih anak saat check-in.')
                ->press('Ya, hapus')
                ->waitForText('berhasil');
        });
    }
}
