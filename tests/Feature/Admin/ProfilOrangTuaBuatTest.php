<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilOrangTuaBuat;
use App\Models\ProfilOrangTua;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilOrangTuaBuatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $orangTua;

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
    }

    private function isiForm(array $override = []): array
    {
        return $override + [
            'pengguna_id' => (string) $this->orangTua->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081310000001',
            'alamat' => 'Jl. Dago No. 101, Bandung',
            'pekerjaan' => 'Karyawan Swasta',
            'kontak_darurat' => 'Rina Santoso - 081399990001',
        ];
    }

    public function test_admin_dapat_membuka_halaman_tambah_profil_orang_tua(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profil-orang-tua.buat'))
            ->assertOk()
            ->assertSee('Tambah Profil Orang Tua')
            ->assertSee('Budi Santoso');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('admin.profil-orang-tua.buat'))
            ->assertForbidden();

        $pengasuh = User::factory()->create()->assignRole('pengasuh');
        $this->actingAs($pengasuh)
            ->get(route('admin.profil-orang-tua.buat'))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('admin.profil-orang-tua.buat'))
            ->assertRedirect(route('login'));
    }

    public function test_memilih_akun_mengisi_nama_lengkap_otomatis_jika_masih_kosong(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaBuat::class)
            ->set('pengguna_id', (string) $this->orangTua->id)
            ->assertSet('nama_lengkap', 'Budi Santoso');
    }

    public function test_admin_berhasil_menambahkan_profil_orang_tua(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaBuat::class)
            ->set($this->isiForm())
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('berhasil ditambahkan');

        $this->assertDatabaseHas('profil_orang_tua', [
            'pengguna_id' => $this->orangTua->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081310000001',
            'alamat' => 'Jl. Dago No. 101, Bandung',
            'pekerjaan' => 'Karyawan Swasta',
            'kontak_darurat' => 'Rina Santoso - 081399990001',
        ]);
    }

    public function test_akun_non_orang_tua_atau_sudah_berprofil_ditolak(): void
    {
        $pengasuh = User::factory()->create()->assignRole('pengasuh');

        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaBuat::class)
            ->set($this->isiForm(['pengguna_id' => (string) $pengasuh->id]))
            ->call('simpan')
            ->assertHasErrors(['pengguna_id']);

        ProfilOrangTua::create([
            'pengguna_id' => $this->orangTua->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081310000001',
        ]);

        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaBuat::class)
            ->set($this->isiForm())
            ->call('simpan')
            ->assertHasErrors(['pengguna_id']);
    }

    public function test_validasi_kolom_wajib_dan_panjang_no_hp(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaBuat::class)
            ->call('simpan')
            ->assertHasErrors(['pengguna_id', 'nama_lengkap', 'no_hp', 'alamat', 'pekerjaan', 'kontak_darurat']);

        Livewire::actingAs($this->admin)
            ->test(ProfilOrangTuaBuat::class)
            ->set($this->isiForm(['no_hp' => '0812']))
            ->call('simpan')
            ->assertHasErrors(['no_hp']);
    }
}
