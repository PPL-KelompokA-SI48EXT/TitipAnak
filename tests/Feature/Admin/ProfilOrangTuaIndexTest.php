<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilOrangTuaIndex;
use App\Models\ProfilOrangTua;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilOrangTuaIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $ortuAktif;

    private User $ortuNonaktif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');

        $this->ortuAktif = User::factory()->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi@titipanak.test',
            'aktif' => true,
        ])->assignRole('orang_tua');

        ProfilOrangTua::create([
            'pengguna_id' => $this->ortuAktif->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081310000001',
            'alamat' => 'Jl. Dago No. 101',
            'pekerjaan' => 'Karyawan Swasta',
            'kontak_darurat' => 'Rina Santoso - 081399990001',
        ]);

        $this->ortuNonaktif = User::factory()->nonaktif()->create([
            'nama' => 'Andi Wijaya',
            'email' => 'andi@titipanak.test',
        ])->assignRole('orang_tua');

        ProfilOrangTua::create([
            'pengguna_id' => $this->ortuNonaktif->id,
            'nama_lengkap' => 'Andi Wijaya',
            'no_hp' => '081310000002',
            'alamat' => 'Jl. Cihampelas No. 45',
            'pekerjaan' => 'Dokter',
            'kontak_darurat' => 'Lisa Wijaya - 081399990002',
        ]);
    }

    public function test_admin_dapat_melihat_daftar_profil_orang_tua_dan_jumlah_aktif(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profil-orang-tua.index'))
            ->assertOk()
            ->assertSee('Daftar Profil Orang Tua')
            ->assertSee('Budi Santoso')
            ->assertSee('Andi Wijaya')
            ->assertSee('Dokter')
            ->assertSee('2 orang tua')
            ->assertSee('1 aktif')
            ->assertSee('Menampilkan 2 dari 2 profil');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->ortuAktif)->get(route('admin.profil-orang-tua.index'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.profil-orang-tua.index'))->assertRedirect(route('login'));
    }

    public function test_cari_berdasarkan_nama_no_hp_pekerjaan_kontak_darurat_dan_email(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->set('q', 'Budi')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Andi Wijaya')
            ->set('q', 'Dokter')
            ->assertSee('Andi Wijaya')
            ->assertDontSee('Budi Santoso')
            ->set('q', 'Rina Santoso')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Andi Wijaya')
            ->set('q', 'andi@titipanak.test')
            ->assertSee('Andi Wijaya');
    }

    public function test_filter_status_aktif_dan_nonaktif(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->call('setStatus', 'aktif')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Andi Wijaya')
            ->call('setStatus', 'nonaktif')
            ->assertSee('Andi Wijaya')
            ->assertDontSee('Budi Santoso')
            ->call('setStatus', 'ngawur')
            ->assertSet('status', '')
            ->assertSee('Budi Santoso')
            ->assertSee('Andi Wijaya');
    }

    public function test_hasil_kosong_dan_reset_filter(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaIndex::class)
            ->set('q', 'tidak ada')
            ->assertSee('Tidak ada hasil')
            ->call('resetFilter')
            ->assertSet('q', '')
            ->assertSet('status', '')
            ->assertSee('Budi Santoso');
    }
}
