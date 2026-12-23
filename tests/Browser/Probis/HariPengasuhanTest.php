<?php

namespace Tests\Browser\Probis;

use App\Models\User;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 2: satu hari pengasuhan.
 * Data awal: anak sudah aktif di kelompok Batita (hasil probis 1).
 * Admin (jadwalkan shift pengasuh) -> Pengasuh (check-in anak, isi laporan
 * harian dengan foto, check-out ke penjemput terdaftar) -> Orang tua (membaca
 * laporan dan foto di hari yang sama).
 */
class HariPengasuhanTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    public function test_admin_menjadwalkan_pengasuh_lalu_satu_hari_pengasuhan_sampai_orang_tua_membaca_laporan(): void
    {
        $foto = $this->berkasGambar('foto-kegiatan.png');
        $pengasuh = User::where('email', 'pengasuh2@titipanak.test')->firstOrFail();
        $hariIni = now()->dayOfWeekIso;

        $this->browse(function (Browser $browser) use ($foto, $pengasuh, $hariIni) {
            // 1. Admin membuat jadwal shift pengasuh untuk kelompok Batita hari ini.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/jadwal-shift/buat')
                ->waitFor('input[wire\\:model="pengasuh_id"]')
                ->click('label:has(input[wire\\:model="pengasuh_id"][value="'.$pengasuh->id.'"])')
                ->click('label:has(input[wire\\:model="kelompok_usia_id"][value="2"])')
                ->click('label:has(input[wire\\:model="hari"][value="'.$hariIni.'"])')
                ->press('Simpan')
                ->waitForText('Jadwal shift berhasil dibuat');

            $this->keluar($browser);

            // 2. Pengasuh melihat anak di kelompoknya dan melakukan check-in.
            $this->masuk($browser, 'pengasuh2@titipanak.test');
            $browser->visit('/pengasuh/presensi')
                ->waitForText('Rafi Ahmad Wijaya')
                ->click('button[aria-label="Check-in Rafi Ahmad Wijaya"]')
                ->waitFor('#kondisi')
                ->type('#kondisi', 'Sehat dan ceria, sarapan di rumah.')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Check-in Rafi Ahmad Wijaya berhasil dicatat');

            // 3. Pengasuh mengisi laporan harian beserta foto kegiatan.
            $browser->visit('/pengasuh/laporan-harian')
                ->waitFor('button[wire\\:click^="bukaForm("]')
                ->click('button[wire\\:click^="bukaForm("]')
                ->waitFor('#status_makan')
                ->select('#status_makan', 'baik')
                ->select('#suasana_hati', 'ceria')
                ->type('#catatan_makan', 'Makan siang habis, minum susu formula.')
                ->type('#durasi_tidur_menit', '90')
                ->type('#catatan_buang_air', 'BAK 3 kali, BAB 1 kali.')
                ->type('#catatan_aktivitas', 'Bermain balok dan menyanyi bersama teman.')
                ->type('#catatan_umum', 'Hari ini sangat aktif.')
                ->attach('#fotoBaru', $foto)
                ->pause(2000)
                ->click('form[wire\\:submit="simpanLaporan"] button[type="submit"]')
                ->waitForText('berhasil');

            // 4. Pengasuh mencatat check-out; anak dijemput penjemput terdaftar.
            $browser->visit('/pengasuh/presensi')
                ->waitFor('button[aria-label="Check-out Rafi Ahmad Wijaya"]')
                ->click('button[aria-label="Check-out Rafi Ahmad Wijaya"]')
                ->waitFor('input[wire\\:model\\.live="penjemput"]')
                ->click('label:has(input[wire\\:model\\.live="penjemput"])')
                ->pause(800)
                ->press('Simpan check-out')
                ->waitForText('Check-out Rafi Ahmad Wijaya berhasil dicatat');

            $this->keluar($browser);

            // 5. Orang tua membaca laporan hari ini.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/laporan-anak')
                ->waitForText('Bermain balok dan menyanyi bersama teman.')
                ->assertSee('Makan siang habis')
                ->assertSee('Hari ini sangat aktif');
        });
    }
}
