<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AkunIndex;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AkunIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengasuh;

    private User $orangTua;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create([
            'nama' => 'Admin Utama',
            'email' => 'admin.utama@titipanak.test',
        ])->assignRole('admin');

        $this->pengasuh = User::factory()->create([
            'nama' => 'Siti Rahmawati',
            'email' => 'siti@titipanak.test',
        ])->assignRole('pengasuh');

        $this->orangTua = User::factory()->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi@titipanak.test',
            'aktif' => false,
        ])->assignRole('orang_tua');
    }

    public function test_admin_dapat_melihat_daftar_semua_akun(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.akun.index'))
            ->assertOk()
            ->assertSee('Daftar Akun Pengguna')
            ->assertSee('Admin Utama')
            ->assertSee('Siti Rahmawati')
            ->assertSee('Budi Santoso')
            ->assertSee('Nonaktif')
            ->assertSee('Menampilkan 3 dari 3 akun');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->pengasuh)->get(route('admin.akun.index'))->assertForbidden();
        $this->actingAs($this->orangTua)->get(route('admin.akun.index'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.akun.index'))->assertRedirect(route('login'));
    }

    public function test_cari_berdasarkan_nama_dan_email(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->set('q', 'siti')
            ->assertSee('Siti Rahmawati')
            ->assertDontSee('Budi Santoso')
            ->assertSee('Menampilkan 1 dari 3 akun')
            ->set('q', 'budi@titipanak.test')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Rahmawati');
    }

    public function test_filter_berdasarkan_peran(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->call('setPeran', 'pengasuh')
            ->assertSee('Siti Rahmawati')
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Admin Utama')
            ->call('setPeran', 'orang_tua')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Rahmawati')
            ->call('setPeran', 'admin')
            ->assertSee('Admin Utama')
            ->assertDontSee('Siti Rahmawati');
    }

    public function test_peran_tidak_valid_jatuh_ke_semua(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->call('setPeran', 'superadmin')
            ->assertSet('peran', '')
            ->assertSee('Menampilkan 3 dari 3 akun');
    }

    public function test_kombinasi_pencarian_dan_filter_kosong_serta_reset(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunIndex::class)
            ->set('q', 'Siti')
            ->set('peran', 'orang_tua')
            ->assertSee('Tidak ada hasil')
            ->call('resetFilter')
            ->assertSet('q', '')
            ->assertSet('peran', '')
            ->assertSee('Siti Rahmawati')
            ->assertSee('Budi Santoso');
    }
}
