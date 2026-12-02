<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProfilPengasuhBuat;
use App\Models\ProfilPengasuh;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilPengasuhBuatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengasuh;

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
    }

    private function isiForm(array $override = []): array
    {
        return $override + [
            'pengguna_id' => (string) $this->pengasuh->id,
            'nama_lengkap' => 'Siti Rahmawati, S.Pd.',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 12, Bandung',
            'tanggal_bergabung' => '2026-11-01',
        ];
    }

    public function test_admin_dapat_membuka_halaman_tambah_profil_pengasuh(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.profil-pengasuh.buat'))
            ->assertOk()
            ->assertSee('Tambah Profil Pengasuh')
            ->assertSee('Siti Rahmawati');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->pengasuh)
            ->get(route('admin.profil-pengasuh.buat'))
            ->assertForbidden();

        $ortu = User::factory()->create()->assignRole('orang_tua');
        $this->actingAs($ortu)
            ->get(route('admin.profil-pengasuh.buat'))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('admin.profil-pengasuh.buat'))
            ->assertRedirect(route('login'));
    }

    public function test_memilih_akun_mengisi_nama_lengkap_otomatis_jika_masih_kosong(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhBuat::class)
            ->set('pengguna_id', (string) $this->pengasuh->id)
            ->assertSet('nama_lengkap', 'Siti Rahmawati');
    }

    public function test_admin_berhasil_menambahkan_profil_pengasuh(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhBuat::class)
            ->set($this->isiForm())
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('berhasil ditambahkan');

        $this->assertDatabaseHas('profil_pengasuh', [
            'pengguna_id' => $this->pengasuh->id,
            'nama_lengkap' => 'Siti Rahmawati, S.Pd.',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 12, Bandung',
        ]);

        $profil = ProfilPengasuh::findOrFail($this->pengasuh->id);
        $this->assertSame('2026-11-01', $profil->tanggal_bergabung->toDateString());
    }

    public function test_akun_non_pengasuh_atau_sudah_berprofil_ditolak(): void
    {
        $ortu = User::factory()->create()->assignRole('orang_tua');

        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhBuat::class)
            ->set($this->isiForm(['pengguna_id' => (string) $ortu->id]))
            ->call('simpan')
            ->assertHasErrors(['pengguna_id']);

        ProfilPengasuh::create([
            'pengguna_id' => $this->pengasuh->id,
            'nama_lengkap' => 'Siti Rahmawati',
            'no_hp' => '081234567890',
            'tanggal_bergabung' => '2026-01-01',
        ]);

        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhBuat::class)
            ->set($this->isiForm())
            ->call('simpan')
            ->assertHasErrors(['pengguna_id']);
    }

    public function test_validasi_kolom_wajib_dan_panjang_no_hp(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhBuat::class)
            ->set(['tanggal_bergabung' => ''])
            ->call('simpan')
            ->assertHasErrors(['pengguna_id', 'nama_lengkap', 'no_hp', 'tanggal_bergabung']);

        Livewire::actingAs($this->admin)
            ->test(ProfilPengasuhBuat::class)
            ->set($this->isiForm(['no_hp' => '0812']))
            ->call('simpan')
            ->assertHasErrors(['no_hp']);
    }
}
