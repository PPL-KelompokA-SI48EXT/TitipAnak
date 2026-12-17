<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilOrangTuaIndex;
use App\Models\ProfilOrangTua;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilOrangTuaHapusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $ortuAktif;

    private User $ortuNonaktif;

    private ProfilOrangTua $profilNonaktif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');

        $this->ortuAktif = User::factory()->create([
            'nama' => 'Budi Aktif',
            'email' => 'budi.aktif@titipanak.test',
            'aktif' => true,
        ])->assignRole('orang_tua');

        ProfilOrangTua::create([
            'pengguna_id' => $this->ortuAktif->id,
            'nama_lengkap' => 'Budi Aktif',
            'no_hp' => '081310000001',
        ]);

        $this->ortuNonaktif = User::factory()->nonaktif()->create([
            'nama' => 'Andi Nonaktif',
            'email' => 'andi.nonaktif@titipanak.test',
        ])->assignRole('orang_tua');

        $this->profilNonaktif = ProfilOrangTua::create([
            'pengguna_id' => $this->ortuNonaktif->id,
            'nama_lengkap' => 'Andi Nonaktif',
            'no_hp' => '081310000002',
        ]);
    }

    public function test_konfirmasi_dan_batal_hapus_tidak_menghapus_profil(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->call('konfirmasiHapus', $this->ortuNonaktif->id)
            ->assertSet('hapusId', $this->ortuNonaktif->id)
            ->assertSee('Hapus profil orang tua?')
            ->assertSee('andi.nonaktif@titipanak.test')
            ->call('batalHapus')
            ->assertSet('hapusId', null);

        $this->assertDatabaseHas('profil_orang_tua', ['pengguna_id' => $this->ortuNonaktif->id]);
    }

    public function test_admin_dapat_menghapus_profil_orang_tua_yang_nonaktif(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->call('konfirmasiHapus', $this->ortuNonaktif->id)
            ->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('berhasil dihapus');

        $this->assertDatabaseMissing('profil_orang_tua', ['pengguna_id' => $this->ortuNonaktif->id]);
    }

    public function test_profil_orang_tua_yang_masih_aktif_tidak_dapat_dihapus(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->call('konfirmasiHapus', $this->ortuAktif->id)
            ->assertSet('hapusId', null)
            ->assertSee('Hanya profil orang tua yang akunnya nonaktif yang dapat dihapus');

        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->set('hapusId', $this->ortuAktif->id)
            ->call('hapus')
            ->assertSee('Hanya profil orang tua yang akunnya nonaktif yang dapat dihapus');

        $this->assertDatabaseHas('profil_orang_tua', ['pengguna_id' => $this->ortuAktif->id]);
    }

    public function test_hapus_profil_yang_sudah_tidak_ada_tidak_error(): void
    {
        $id = $this->ortuNonaktif->id;
        $this->profilNonaktif->delete();

        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->set('hapusId', $id)
            ->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('Profil orang tua sudah tidak ada');
    }

    public function test_non_admin_ditolak_saat_menghapus_profil(): void
    {
        Livewire::actingAs($this->ortuAktif)
            ->test(ProfilOrangTuaIndex::class)
            ->call('konfirmasiHapus', $this->ortuNonaktif->id)
            ->assertForbidden();

        Livewire::actingAs($this->ortuAktif)
            ->test(ProfilOrangTuaIndex::class)
            ->set('hapusId', $this->ortuNonaktif->id)
            ->call('hapus')
            ->assertForbidden();

        $this->assertDatabaseHas('profil_orang_tua', ['pengguna_id' => $this->ortuNonaktif->id]);
    }
}
