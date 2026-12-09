<?php

namespace Tests\Feature;

use App\Livewire\Admin\PaketLayananCreate;
use App\Livewire\Admin\PaketLayananIndex as AdminPaketLayananIndex;
use App\Livewire\OrangTua\PendaftaranBuat;
use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaketKategoriUsiaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $orangTua;

    private KelompokUsia $bayi;

    private KelompokUsia $balita;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');
        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->bayi = KelompokUsia::create([
            'nama' => 'Bayi',
            'usia_min_bulan' => 3,
            'usia_maks_bulan' => 11,
            'kapasitas' => 8,
        ]);
        $this->balita = KelompokUsia::create([
            'nama' => 'Balita',
            'usia_min_bulan' => 36,
            'usia_maks_bulan' => 47,
            'kapasitas' => 15,
        ]);
    }

    public function test_admin_dapat_menambah_dan_mengubah_paket_dengan_kategori_usia_dan_durasi(): void
    {
        Livewire::actingAs($this->admin)
            ->test(PaketLayananCreate::class)
            ->set('nama', 'Full Day Bayi')
            ->set('kelompok_usia_id', (string) $this->bayi->id)
            ->set('harga', '3000000')
            ->set('durasi_hari', '30')
            ->set('deskripsi', 'Perawatan khusus bayi 3-11 bulan.')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.paket-layanan.index'));

        $paket = PaketLayanan::where('nama', 'Full Day Bayi')->firstOrFail();
        $this->assertSame($this->bayi->id, $paket->kelompok_usia_id);
        $this->assertSame(30, $paket->durasi_hari);

        Livewire::actingAs($this->admin)
            ->test(AdminPaketLayananIndex::class)
            ->assertSee('Bayi')
            ->assertSee('30 hari')
            ->call('mulaiEdit', $paket->id)
            ->assertSet('editKelompokUsiaId', (string) $this->bayi->id)
            ->assertSet('editDurasiHari', '30')
            ->set('editKelompokUsiaId', (string) $this->balita->id)
            ->set('editDurasiHari', '60')
            ->set('editHarga', '2200000')
            ->call('simpanEdit')
            ->assertHasNoErrors();

        $paket->refresh();
        $this->assertSame($this->balita->id, $paket->kelompok_usia_id);
        $this->assertSame(60, $paket->durasi_hari);
        $this->assertSame('2200000.00', (string) $paket->harga);
    }

    public function test_orang_tua_melihat_kategori_usia_dan_dapat_memfilter_di_pendaftaran(): void
    {
        $paketBayi = PaketLayanan::create([
            'nama' => 'Full Day Bayi',
            'kelompok_usia_id' => $this->bayi->id,
            'harga' => 3000000,
            'durasi_hari' => 30,
            'aktif' => true,
        ]);
        $paketBalita = PaketLayanan::create([
            'nama' => 'Full Day Balita',
            'kelompok_usia_id' => $this->balita->id,
            'harga' => 2200000,
            'durasi_hari' => 30,
            'aktif' => true,
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.paket-layanan.index'))
            ->assertOk()
            ->assertSee('Bayi')
            ->assertSee('Balita')
            ->assertSee('30 hari')
            ->assertSee(route('orang-tua.pendaftaran.buat', ['paket' => $paketBayi->id]), false);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranBuat::class)
            ->assertSee('Full Day Bayi')
            ->assertSee('Full Day Balita')
            ->set('filter_kelompok_usia_id', (string) $this->bayi->id)
            ->assertSee('Full Day Bayi')
            ->assertDontSee('Full Day Balita')
            ->set('paket_layanan_id', (string) $paketBayi->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('pendaftaran', [
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $paketBayi->id,
            'status' => 'draft',
        ]);
    }
}
