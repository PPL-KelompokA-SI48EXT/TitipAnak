<?php

namespace Tests\Browser\Probis;

use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 18: admin mengoreksi dan menarik tagihan yang belum lunas.
 * Admin (cari tagihan, ubah nominal, hapus tagihan) -> Orang tua (melihat
 * nominal baru; tagihan yang dihapus tidak ada lagi).
 */
class TagihanAdminTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);

        // Tagihan tambahan yang belum punya pembayaran, sehingga boleh dihapus.
        \App\Models\Tagihan::create([
            'id' => 7,
            'pendaftaran_id' => 1,
            'nomor_tagihan' => 'TGH-'.now()->format('Ym').'-0007',
            'jumlah' => 500000,
            'status' => 'belum_lunas',
            'diterbitkan_pada' => now(),
            'jatuh_tempo' => now()->addDays(10)->toDateString(),
        ]);
    }

    public function test_admin_mengubah_nominal_dan_menghapus_tagihan_belum_lunas(): void
    {
        $bulan = now()->format('Ym');
        $cari = 'input[wire\\:model\\.live\\.debounce\\.300ms="cariTagihan"]';
        $emailPemilik = fn (int $tagihanId) => \App\Models\Tagihan::findOrFail($tagihanId)->pendaftaran->orangTua->email;

        $this->browse(function (Browser $browser) use ($bulan, $cari, $emailPemilik) {
            $ortuEdit = $emailPemilik(4);
            $ortuHapus = $emailPemilik(7);

            $this->masuk($browser, 'admin@titipanak.test');

            // 1. Admin mencari tagihan 0004 berdasarkan nomor: hanya satu baris tersisa.
            $browser->visit('/admin/tagihan')
                ->waitFor($cari)
                ->type($cari, "TGH-{$bulan}-0004")
                ->pause(1200)
                ->assertSeeIn('#daftar-tagihan-heading + p', 'Pantau')
                ->assertSee('1 tagihan');

            // 2. Admin mencari tagihan 0007 lalu menghapusnya (belum punya pembayaran).
            $browser->type($cari, "TGH-{$bulan}-0007")
                ->waitFor('#hapus-tagihan-7')
                ->click('#hapus-tagihan-7')
                ->waitFor('button[wire\\:click="hapusTagihan"]')
                ->click('button[wire\\:click="hapusTagihan"]')
                ->waitForText('berhasil');

            // 3. Muat ulang: tagihan 0007 hilang. Nominal tagihan 0004 dikoreksi.
            $browser->visit('/admin/tagihan')
                ->waitFor('#ubah-tagihan-4')
                ->assertDontSee("TGH-{$bulan}-0007")
                ->click('#ubah-tagihan-4')
                ->waitFor('#editJumlah')
                ->type('#editJumlah', '1234000')
                ->click('form[wire\\:submit="simpanEditTagihan"] button[type="submit"]')
                ->waitForText('Nominal tagihan berhasil diperbarui');
            $this->keluar($browser);

            // 4. Orang tua pemilik tagihan 0004 melihat nominal baru.
            $this->masuk($browser, $ortuEdit);
            $browser->visit('/orang-tua/tagihan')->waitForText('1.234.000');
            $this->keluar($browser);

            // 5. Orang tua pemilik tagihan 0007 tidak melihatnya lagi.
            $this->masuk($browser, $ortuHapus);
            $browser->visit('/orang-tua/tagihan')->pause(1500)->assertDontSee("TGH-{$bulan}-0007");
        });
    }
}
