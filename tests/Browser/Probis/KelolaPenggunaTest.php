<?php

namespace Tests\Browser\Probis;

use App\Models\ProfilPengasuh;
use App\Models\User;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 20: admin merapikan data anak dan profil staf.
 * Admin (ubah nama anak, ubah profil pengasuh) -> Orang tua (melihat nama
 * anak yang sudah dikoreksi).
 */
class KelolaPenggunaTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    public function test_admin_mengoreksi_data_anak_dan_profil_pengasuh(): void
    {
        $profil = ProfilPengasuh::where('pengguna_id', User::where('email', 'pengasuh2@titipanak.test')->value('id'))->firstOrFail();

        $this->browse(function (Browser $browser) use ($profil) {
            $this->masuk($browser, 'admin@titipanak.test');

            // 1. Admin mencari anak lalu mengoreksi namanya.
            $browser->visit('/admin/anak')
                ->waitFor('input[type="search"]')
                ->type('input[type="search"]', 'Rafi')
                ->waitForText('Rafi Ahmad Wijaya')
                ->visit('/admin/anak/2/ubah')
                ->waitFor('#nama_lengkap')
                ->type('#nama_lengkap', 'Rafi Ahmad Wijaya Putra')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('berhasil');

            // 2. Admin memperbarui nomor HP pengasuh.
            $browser->visit('/admin/pengasuh/profil/'.$profil->pengguna_id.'/ubah')
                ->waitFor('#no_hp')
                ->type('#no_hp', '081511122233')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('berhasil diperbarui');
            $this->keluar($browser);

            // 3. Orang tua melihat nama anak yang sudah dikoreksi.
            $this->masuk($browser, 'ortu2@titipanak.test');
            $browser->visit('/orang-tua/anak')
                ->waitForText('Rafi Ahmad Wijaya Putra');
        });
    }
}
