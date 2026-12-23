<?php

namespace Tests\Browser;

use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PaketLayananDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    private User $admin;

    private User $orangTua;

    private KelompokUsia $bayi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');
        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->bayi = KelompokUsia::create([
            'nama' => 'Bayi',
            'usia_min_bulan' => 3,
            'usia_maks_bulan' => 11,
            'kapasitas' => 8,
        ]);
    }

    public function test_admin_crud_paket_layanan_dengan_kategori_usia_dan_durasi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/paket-layanan')
                ->assertSee('Paket Layanan')
                ->clickLink('Tambah paket')
                ->waitForLocation('/admin/paket-layanan/tambah')
                ->type('#nama', 'Full Day Bayi Dusk')
                ->select('#kelompok_usia_id', (string) $this->bayi->id)
                ->type('#harga', '2750000')
                ->clear('#durasi_hari')
                ->type('#durasi_hari', '30')
                ->type('#deskripsi', 'Paket harian khusus bayi.')
                ->press('Simpan paket')
                ->waitForLocation('/admin/paket-layanan')
                ->waitForText('Paket layanan berhasil ditambahkan.')
                ->assertSee('Full Day Bayi Dusk')
                ->assertSee('Bayi')
                ->assertSee('30 hari');

            $paket = PaketLayanan::where('nama', 'Full Day Bayi Dusk')->firstOrFail();

            $browser->press('Edit')
                ->waitFor('#editHarga')
                ->clear('#editHarga')
                ->type('#editHarga', '3100000')
                ->clear('#editDurasiHari')
                ->type('#editDurasiHari', '45')
                ->press('Simpan perubahan')
                ->waitForText('Paket layanan berhasil diperbarui.')
                ->assertSee('Rp 3.100.000,00')
                ->assertSee('45 hari')
                ->click("#hapus-paket-{$paket->id}")
                ->waitForText('Hapus paket permanen?')
                ->press('Ya, hapus permanen')
                ->waitForText('Paket layanan berhasil dihapus permanen.')
                ->assertDontSee('Full Day Bayi Dusk');
        });
    }

    public function test_orang_tua_melihat_paket_dan_memilih_untuk_daftar(): void
    {
        $paket = PaketLayanan::create([
            'nama' => 'Half Day Bayi',
            'kelompok_usia_id' => $this->bayi->id,
            'deskripsi' => 'Layanan setengah hari untuk bayi.',
            'harga' => 1600000,
            'durasi_hari' => 30,
            'aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($paket) {
            $browser->loginAs($this->orangTua)
                ->visit('/orang-tua/paket-layanan')
                ->assertSee('Half Day Bayi')
                ->assertSee('Bayi')
                ->assertSee('30 hari')
                ->assertSee('Rp 1.600.000,00')
                ->clickLink('Pilih & Daftar')
                ->waitForLocation('/orang-tua/pendaftaran/buat')
                ->assertQueryStringHas('paket', (string) $paket->id)
                ->assertChecked("input[type='radio'][value='{$paket->id}']");
        });
    }
}
