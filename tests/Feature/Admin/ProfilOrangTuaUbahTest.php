<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilOrangTuaUbah;
use App\Models\ProfilOrangTua;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilOrangTuaUbahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $orangTua;

    private ProfilOrangTua $profil;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');
        $this->orangTua = User::factory()->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi@titipanak.test',
        ])->assignRole('orang_tua');

        $this->profil = ProfilOrangTua::create([
            'pengguna_id' => $this->orangTua->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081310000001',
            'alamat' => 'Jl. Dago No. 101, Bandung',
            'pekerjaan' => 'Karyawan Swasta',
            'kontak_darurat' => 'Rina Santoso - 081399990001',
        ]);
    }

    public function test_admin_dapat_membuka_halaman_ubah_profil_orang_tua(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profil-orang-tua.ubah', $this->profil))
            ->assertOk()
            ->assertSee('Ubah Profil Orang Tua')
            ->assertSee('Budi Santoso')
            ->assertSee('081310000001');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('admin.profil-orang-tua.ubah', $this->profil))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('admin.profil-orang-tua.ubah', $this->profil))
            ->assertRedirect(route('login'));
    }

    public function test_admin_dapat_mengubah_data_profil_orang_tua(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaUbah::class, ['profilOrangTua' => $this->profil])
            ->set('nama_lengkap', 'Budi Santoso, S.T.')
            ->set('no_hp', '081399998888')
            ->set('alamat', 'Jl. Riau No. 99, Bandung')
            ->set('pekerjaan', 'Wirausaha')
            ->set('kontak_darurat', 'Sari Santoso - 081388887777')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.profil-orang-tua.index'));

        $this->profil->refresh();
        $this->assertSame('Budi Santoso, S.T.', $this->profil->nama_lengkap);
        $this->assertSame('081399998888', $this->profil->no_hp);
        $this->assertSame('Jl. Riau No. 99, Bandung', $this->profil->alamat);
        $this->assertSame('Wirausaha', $this->profil->pekerjaan);
        $this->assertSame('Sari Santoso - 081388887777', $this->profil->kontak_darurat);
    }

    public function test_validasi_kolom_wajib_dan_panjang_no_hp(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaUbah::class, ['profilOrangTua' => $this->profil])
            ->set('nama_lengkap', '')
            ->set('no_hp', '0812')
            ->set('alamat', '')
            ->set('pekerjaan', '')
            ->set('kontak_darurat', '')
            ->call('simpan')
            ->assertHasErrors(['nama_lengkap', 'no_hp', 'alamat', 'pekerjaan', 'kontak_darurat']);
    }
}
