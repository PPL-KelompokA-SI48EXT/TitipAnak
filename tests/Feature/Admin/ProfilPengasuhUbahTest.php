<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilPengasuhUbah;
use App\Models\ProfilPengasuh;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilPengasuhUbahTest extends TestCase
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
            'nama' => 'Siti Rahmawati',
            'email' => 'siti@titipanak.test',
        ])->assignRole('pengasuh');

        $this->profil = ProfilPengasuh::create([
            'pengguna_id' => $this->pengasuh->id,
            'nama_lengkap' => 'Siti Rahmawati',
            'no_hp' => '081210000001',
            'alamat' => 'Jl. Melati No. 12',
            'tanggal_bergabung' => '2025-01-10',
        ]);
    }

    public function test_admin_dapat_membuka_halaman_ubah_profil_pengasuh(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profil-pengasuh.ubah', $this->profil))
            ->assertOk()
            ->assertSee('Ubah Profil Pengasuh')
            ->assertSee('Siti Rahmawati')
            ->assertSee('081210000001');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->pengasuh)
            ->get(route('admin.profil-pengasuh.ubah', $this->profil))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('admin.profil-pengasuh.ubah', $this->profil))
            ->assertRedirect(route('login'));
    }

    public function test_admin_dapat_mengubah_data_profil_pengasuh(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhUbah::class, ['profilPengasuh' => $this->profil])
            ->set('nama_lengkap', 'Siti Rahmawati, M.Pd.')
            ->set('no_hp', '081299998888')
            ->set('alamat', 'Jl. Anggrek No. 99, Bandung')
            ->set('tanggal_bergabung', '2025-02-01')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.profil-pengasuh.index'));

        $this->profil->refresh();
        $this->assertSame('Siti Rahmawati, M.Pd.', $this->profil->nama_lengkap);
        $this->assertSame('081299998888', $this->profil->no_hp);
        $this->assertSame('Jl. Anggrek No. 99, Bandung', $this->profil->alamat);
        $this->assertSame('2025-02-01', $this->profil->tanggal_bergabung->toDateString());
    }

    public function test_validasi_kolom_wajib_dan_panjang_no_hp(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhUbah::class, ['profilPengasuh' => $this->profil])
            ->set('nama_lengkap', '')
            ->set('no_hp', '0812')
            ->set('tanggal_bergabung', '')
            ->call('simpan')
            ->assertHasErrors(['nama_lengkap', 'no_hp', 'tanggal_bergabung']);
    }
}
