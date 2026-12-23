<?php

namespace Tests\Browser\Probis;

use App\Models\JadwalShift;
use App\Models\User;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 3: anak dijemput orang di luar daftar penjemput.
 * Orang tua (ajukan izin + foto KTP) -> Pengasuh (periksa KTP, setujui) ->
 * Pengasuh (check-in pagi, check-out sore ke penjemput berizin) ->
 * Orang tua (melihat izin sudah dipakai).
 * Data awal: anak aktif di Batita dan shift pengasuh hari ini.
 */
class IzinPenjemputanKhususTest extends ProbisTestCase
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

    public function test_izin_penjemputan_khusus_dari_pengajuan_sampai_anak_dijemput(): void
    {
        $ktp = $this->berkasGambar('ktp-rina.png');

        $this->browse(function (Browser $browser) use ($ktp) {
            // 1. Orang tua mengajukan izin untuk tante yang menjemput hari ini.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/izin-penjemputan')
                ->waitFor('button[wire\\:click="bukaForm"]')
                ->click('button[wire\\:click="bukaForm"]')
                ->waitFor('#nama_penjemput')
                ->select('#anak_id', '2')
                ->type('#nama_penjemput', 'Rina Kusuma')
                ->type('#alasan', 'Kami mendadak rapat, tante Rina yang menjemput.')
                ->attach('#foto_identitas', $ktp)
                ->pause(1500)
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Izin penjemputan berhasil diajukan dan menunggu validasi pengasuh')
                ->assertSee('Rina Kusuma');

            $this->keluar($browser);

            // 2. Pengasuh memeriksa KTP, lalu menyetujui izin.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/izin-penjemputan')
                ->waitForText('Rina Kusuma')
                ->click('button[wire\\:click^="lihatFoto("]')
                ->waitFor('button[wire\\:click="tutupFoto"]')
                ->click('button[wire\\:click="tutupFoto"]')
                ->pause(500)
                ->click('button[wire\\:click^="setujui("]')
                ->waitForText('Izin penjemputan Rafi Ahmad Wijaya');

            // 3. Anak datang pagi (check-in) dan dijemput sore memakai izin tadi.
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria.')
                ->press('Simpan check-in')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat');

            $browser->click('button[aria-label="Check-out Rafi Ahmad Wijaya"]')
                ->waitFor('label:has(input[value^="izin-"])')
                ->click('label:has(input[value^="izin-"])')
                ->pause(800)
                ->press('Simpan check-out')
                ->waitForText('Dijemput oleh Rina Kusuma (izin penjemputan)');

            $this->keluar($browser);

            // 4. Orang tua melihat izin sudah dipakai: tombol ubah tidak tersedia lagi.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/izin-penjemputan')
                ->waitForText('Rina Kusuma')
                ->assertDontSee('Batalkan');
        });
    }
}
