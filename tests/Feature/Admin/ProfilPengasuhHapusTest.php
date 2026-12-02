<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilPengasuhIndex;
use App\Models\ProfilPengasuh;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilPengasuhHapusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengasuh;

    private ProfilPengasuh $profil;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');
        $this->pengasuh = User::factory()->create([
            'nama' => 'Dewi Lestari',
            'email' => 'dewi@titipanak.test',
        ])->assignRole('pengasuh');

        $this->profil = ProfilPengasuh::create([
            'pengguna_id' => $this->pengasuh->id,
            'nama_lengkap' => 'Dewi Lestari',
            'no_hp' => '081210000002',
            'alamat' => 'Jl. Kenanga No. 5',
            'tanggal_bergabung' => '2024-03-15',
        ]);
    }

    public function test_konfirmasi_dan_batal_hapus_tidak_menghapus_profil(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhIndex::class)
            ->call('konfirmasiHapus', $this->pengasuh->id)
            ->assertSet('hapusId', $this->pengasuh->id)
            ->assertSee('Hapus profil pengasuh?')
            ->assertSee('dewi@titipanak.test')
            ->call('batalHapus')
            ->assertSet('hapusId', null);

        $this->assertDatabaseHas('profil_pengasuh', ['pengguna_id' => $this->pengasuh->id]);
    }

    public function test_admin_dapat_menghapus_profil_pengasuh(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhIndex::class)
            ->call('konfirmasiHapus', $this->pengasuh->id)
            ->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('berhasil dihapus');

        $this->assertDatabaseMissing('profil_pengasuh', ['pengguna_id' => $this->pengasuh->id]);
    }

    public function test_hapus_profil_yang_sudah_tidak_ada_tidak_error(): void
    {
        $id = $this->pengasuh->id;
        $this->profil->delete();

        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhIndex::class)
            ->set('hapusId', $id)
            ->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('Profil pengasuh sudah tidak ada');
    }

    public function test_non_admin_ditolak_saat_menghapus_profil(): void
    {
        Livewire::actingAs($this->pengasuh)
            ->test(ProfilPengasuhIndex::class)
            ->set('hapusId', $this->pengasuh->id)
            ->call('hapus')
            ->assertForbidden();

        $this->assertDatabaseHas('profil_pengasuh', ['pengguna_id' => $this->pengasuh->id]);
    }
}
