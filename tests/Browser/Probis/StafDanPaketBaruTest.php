<?php

namespace Tests\Browser\Probis;

use App\Models\User;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 8: onboarding pengasuh baru dan paket layanan baru.
 * Admin (akun, profil, shift pengasuh baru; tambah paket) -> Pengasuh baru
 * (masuk dan melihat jadwal) -> Orang tua (melihat paket baru).
 */
class StafDanPaketBaruTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    public function test_admin_menyiapkan_pengasuh_baru_dan_paket_baru(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Admin membuat akun pengasuh baru.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/akun/buat')
                ->waitFor('#nama')
                ->type('#nama', 'Maya Anggraini')
                ->type('#email', 'maya.anggraini@titipanak.test')
                ->select('#role', 'pengasuh')
                ->type('#password', 'sandi12345')
                ->type('#password_confirmation', 'sandi12345')
                ->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Akun Pengasuh untuk Maya Anggraini berhasil dibuat');

            $maya = User::where('email', 'maya.anggraini@titipanak.test')->firstOrFail();

            // 2. Admin melengkapi profil pengasuh.
            $browser->visit('/admin/pengasuh/profil/buat')
                ->waitFor('#pengguna_id')
                ->select('#pengguna_id', (string) $maya->id)
                ->pause(500)
                ->type('#nama_lengkap', 'Maya Anggraini')
                ->type('#no_hp', '081377788899')
                ->type('#alamat', 'Jl. Kenanga No. 8, Bandung');
            $this->isiNilai($browser, '#tanggal_bergabung', now()->toDateString());
            $browser->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Profil pengasuh Maya Anggraini berhasil ditambahkan');

            // 3. Admin menjadwalkan shift Maya di kelompok Batita hari ini.
            $browser->visit('/admin/jadwal-shift/buat')
                ->waitFor('input[wire\\:model="pengasuh_id"]')
                ->click('label:has(input[wire\\:model="pengasuh_id"][value="'.$maya->id.'"])')
                ->click('label:has(input[wire\\:model="kelompok_usia_id"][value="2"])')
                ->click('label:has(input[wire\\:model="hari"][value="'.now()->dayOfWeekIso.'"])')
                ->press('Simpan')
                ->waitForText('Jadwal shift berhasil dibuat');

            // 4. Admin menambahkan paket layanan baru.
            $browser->visit('/admin/paket-layanan/tambah')
                ->waitFor('#nama')
                ->type('#nama', 'Paket Intensif Akhir Pekan')
                ->select('#kelompok_usia_id', '2')
                ->type('#harga', '1250000')
                ->type('#durasi_hari', '30')
                ->type('#deskripsi', 'Pengasuhan akhir pekan dengan kegiatan terstruktur.')
                ->click('form[wire\\:submit] button[type="submit"]')
                ->waitForText('Paket layanan berhasil ditambahkan');

            $this->keluar($browser);

            // 5. Pengasuh baru masuk dengan akun yang baru dibuat dan melihat jadwalnya.
            $this->masuk($browser, 'maya.anggraini@titipanak.test', 'sandi12345');
            $browser->visit('/pengasuh/jadwal-saya')
                ->waitForText('Batita');

            $this->keluar($browser);

            // 6. Orang tua melihat paket baru di daftar paket layanan.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/paket-layanan')
                ->waitForText('Paket Intensif Akhir Pekan');
        });
    }
}
