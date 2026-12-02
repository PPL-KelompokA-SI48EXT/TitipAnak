<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AkunIndex;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AkunHapusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['nama' => 'Admin Utama'])->assignRole('admin');
        $this->target = User::factory()->create([
            'nama' => 'Akun Tidak Dipakai',
            'email' => 'tidak.dipakai@titipanak.test',
        ])->assignRole('orang_tua');
    }

    public function test_konfirmasi_dan_batal_hapus_tidak_menghapus_akun(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->call('konfirmasiHapus', $this->target->id)
            ->assertSet('hapusId', $this->target->id)
            ->assertSee('Hapus akun pengguna?')
            ->assertSee('tidak.dipakai@titipanak.test')
            ->call('batalHapus')
            ->assertSet('hapusId', null);

        $this->assertNotSoftDeleted('pengguna', ['id' => $this->target->id]);
    }

    public function test_admin_dapat_menghapus_akun_yang_tidak_dipakai(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->call('konfirmasiHapus', $this->target->id)
            ->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('berhasil dihapus');

        $this->assertSoftDeleted('pengguna', ['id' => $this->target->id]);
    }

    public function test_admin_tidak_dapat_menghapus_akun_sendiri(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->call('konfirmasiHapus', $this->admin->id)
            ->assertSet('hapusId', null)
            ->assertSee('tidak dapat menghapus akun yang sedang dipakai');

        $this->assertNotSoftDeleted('pengguna', ['id' => $this->admin->id]);
    }

    public function test_hapus_akun_yang_sudah_dihapus_tidak_error(): void
    {
        $id = $this->target->id;
        $this->target->delete();

        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->set('hapusId', $id)
            ->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('Akun sudah tidak ada');
    }

    public function test_non_admin_ditolak_saat_menghapus_akun(): void
    {
        $pengasuh = User::factory()->create()->assignRole('pengasuh');

        Livewire::actingAs($pengasuh)
            ->test(AkunIndex::class)
            ->set('hapusId', $this->target->id)
            ->call('hapus')
            ->assertForbidden();

        $this->assertNotSoftDeleted('pengguna', ['id' => $this->target->id]);
    }
}
