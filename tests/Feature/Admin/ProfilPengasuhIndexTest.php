<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilPengasuhIndex;
use App\Models\ProfilPengasuh;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilPengasuhIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengasuhAktif;

    private User $pengasuhNonaktif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');

        $this->pengasuhAktif = User::factory()->create([
            'nama' => 'Siti Rahmawati',
            'email' => 'siti@titipanak.test',
            'aktif' => true,
        ])->assignRole('pengasuh');

        ProfilPengasuh::create([
            'pengguna_id' => $this->pengasuhAktif->id,
            'nama_lengkap' => 'Siti Rahmawati, S.Pd.',
            'no_hp' => '081210000001',
            'alamat' => 'Jl. Melati No. 12',
            'tanggal_bergabung' => '2025-01-10',
        ]);

        $this->pengasuhNonaktif = User::factory()->nonaktif()->create([
            'nama' => 'Dewi Lestari',
            'email' => 'dewi@titipanak.test',
        ])->assignRole('pengasuh');

        ProfilPengasuh::create([
            'pengguna_id' => $this->pengasuhNonaktif->id,
            'nama_lengkap' => 'Dewi Lestari',
            'no_hp' => '081210000002',
            'alamat' => 'Jl. Kenanga No. 5',
            'tanggal_bergabung' => '2024-03-15',
        ]);
    }

    public function test_admin_dapat_melihat_daftar_profil_pengasuh_dan_jumlah_aktif(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profil-pengasuh.index'))
            ->assertOk()
            ->assertSee('Daftar Profil Pengasuh')
            ->assertSee('Siti Rahmawati, S.Pd.')
            ->assertSee('Dewi Lestari')
            ->assertSee('2 pengasuh')
            ->assertSee('1 aktif')
            ->assertSee('Menampilkan 2 dari 2 profil');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->pengasuhAktif)->get(route('admin.profil-pengasuh.index'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.profil-pengasuh.index'))->assertRedirect(route('login'));
    }

    public function test_cari_berdasarkan_nama_no_hp_dan_email(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhIndex::class)
            ->set('q', 'Siti')
            ->assertSee('Siti Rahmawati, S.Pd.')
            ->assertDontSee('Dewi Lestari')
            ->set('q', '081210000002')
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Siti Rahmawati, S.Pd.')
            ->set('q', 'siti@titipanak.test')
            ->assertSee('Siti Rahmawati, S.Pd.');
    }

    public function test_filter_status_aktif_dan_nonaktif(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhIndex::class)
            ->call('setStatus', 'aktif')
            ->assertSee('Siti Rahmawati, S.Pd.')
            ->assertDontSee('Dewi Lestari')
            ->call('setStatus', 'nonaktif')
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Siti Rahmawati, S.Pd.')
            ->call('setStatus', 'ngawur')
            ->assertSet('status', '')
            ->assertSee('Siti Rahmawati, S.Pd.')
            ->assertSee('Dewi Lestari');
    }

    public function test_hasil_kosong_dan_reset_filter(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhIndex::class)
            ->set('q', 'tidak ada')
            ->assertSee('Tidak ada hasil')
            ->call('resetFilter')
            ->assertSet('q', '')
            ->assertSet('status', '')
            ->assertSee('Siti Rahmawati, S.Pd.');
    }
}
