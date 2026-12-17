<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\ProfilSaya;
use App\Models\ProfilOrangTua;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilSayaTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->orangTua = User::factory()->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi@titipanak.test',
        ])->assignRole('orang_tua');

        ProfilOrangTua::create([
            'pengguna_id' => $this->orangTua->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081310000001',
            'alamat' => 'Jl. Dago No. 101, Bandung',
            'pekerjaan' => 'Karyawan Swasta',
            'kontak_darurat' => 'Rina Santoso - 081399990001',
        ]);
    }

    public function test_orang_tua_dapat_melihat_halaman_profil_saya(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.profil'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Budi Santoso')
            ->assertSee('081310000001')
            ->assertSee('Rina Santoso - 081399990001');
    }

    public function test_selain_orang_tua_ditolak(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $pengasuh = User::factory()->create()->assignRole('pengasuh');

        $this->actingAs($admin)->get(route('orang-tua.profil'))->assertForbidden();
        $this->actingAs($pengasuh)->get(route('orang-tua.profil'))->assertForbidden();

        auth()->logout();
        $this->get(route('orang-tua.profil'))->assertRedirect(route('login'));
    }

    public function test_orang_tua_dapat_mengubah_profil_dan_kontak_darurat(): void
    {
        Livewire::actingAs($this->orangTua)
            ->test(ProfilSaya::class)
            ->set('nama_lengkap', 'Budi Santoso, S.T.')
            ->set('no_hp', '081322223333')
            ->set('alamat', 'Jl. Riau No. 88, Bandung')
            ->set('pekerjaan', 'Wirausaha')
            ->set('kontak_darurat', 'Sari Santoso - 081388887777')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Profil Anda berhasil diperbarui');

        $this->assertDatabaseHas('profil_orang_tua', [
            'pengguna_id' => $this->orangTua->id,
            'nama_lengkap' => 'Budi Santoso, S.T.',
            'no_hp' => '081322223333',
            'alamat' => 'Jl. Riau No. 88, Bandung',
            'pekerjaan' => 'Wirausaha',
            'kontak_darurat' => 'Sari Santoso - 081388887777',
        ]);
    }

    public function test_orang_tua_tanpa_profil_dapat_melengkapi_profil_baru(): void
    {
        $ortuBaru = User::factory()->create(['nama' => 'Maya Anggraini'])->assignRole('orang_tua');

        Livewire::actingAs($ortuBaru)
            ->test(ProfilSaya::class)
            ->assertSet('nama_lengkap', 'Maya Anggraini')
            ->set('no_hp', '081310000006')
            ->set('alamat', 'Jl. Pasteur No. 14, Bandung')
            ->set('pekerjaan', 'Desainer')
            ->set('kontak_darurat', 'Doni Anggraini - 081399990006')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('profil_orang_tua', [
            'pengguna_id' => $ortuBaru->id,
            'kontak_darurat' => 'Doni Anggraini - 081399990006',
        ]);
    }

    public function test_validasi_kolom_wajib_dan_panjang_no_hp(): void
    {
        Livewire::actingAs($this->orangTua)
            ->test(ProfilSaya::class)
            ->set('nama_lengkap', '')
            ->set('no_hp', '0812')
            ->set('alamat', '')
            ->set('pekerjaan', '')
            ->set('kontak_darurat', '')
            ->call('simpan')
            ->assertHasErrors(['nama_lengkap', 'no_hp', 'alamat', 'pekerjaan', 'kontak_darurat']);
    }

    public function test_no_hp_menolak_huruf_dan_menerima_format_angka(): void
    {
        Livewire::actingAs($this->orangTua)
            ->test(ProfilSaya::class)
            ->set('no_hp', 'abcdefghij')
            ->call('simpan')
            ->assertHasErrors(['no_hp']);

        Livewire::actingAs($this->orangTua)
            ->test(ProfilSaya::class)
            ->set('no_hp', '0813abc4567')
            ->call('simpan')
            ->assertHasErrors(['no_hp']);

        Livewire::actingAs($this->orangTua)
            ->test(ProfilSaya::class)
            ->set('no_hp', '+6281310000001')
            ->call('simpan')
            ->assertHasNoErrors();
    }
}
