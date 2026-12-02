<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\AkunSaya;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AkunSayaTest extends TestCase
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
            'password' => 'password123',
        ])->assignRole('orang_tua');
    }

    public function test_orang_tua_dapat_melihat_halaman_akun_saya(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.akun'))
            ->assertOk()
            ->assertSee('Akun Saya')
            ->assertSee('Budi Santoso')
            ->assertSee('budi@titipanak.test');
    }

    public function test_selain_orang_tua_ditolak(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $pengasuh = User::factory()->create()->assignRole('pengasuh');

        $this->actingAs($admin)->get(route('orang-tua.akun'))->assertForbidden();
        $this->actingAs($pengasuh)->get(route('orang-tua.akun'))->assertForbidden();

        auth()->logout();
        $this->get(route('orang-tua.akun'))->assertRedirect(route('login'));
    }

    public function test_orang_tua_dapat_mengubah_nama_dan_email_sendiri(): void
    {
        Livewire::actingAs($this->orangTua)
            ->test(AkunSaya::class)
            ->set('nama', 'Budi Santoso Baru')
            ->set('email', 'Budi.Baru@titipanak.test')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Data akun Anda berhasil diperbarui');

        $this->orangTua->refresh();
        $this->assertSame('Budi Santoso Baru', $this->orangTua->nama);
        $this->assertSame('budi.baru@titipanak.test', $this->orangTua->email);
    }

    public function test_email_duplikat_milik_akun_lain_ditolak(): void
    {
        User::factory()->create(['email' => 'lain@titipanak.test']);

        Livewire::actingAs($this->orangTua)
            ->test(AkunSaya::class)
            ->set('email', 'lain@titipanak.test')
            ->call('simpan')
            ->assertHasErrors(['email']);
    }

    public function test_ubah_kata_sandi_memerlukan_kata_sandi_saat_ini_yang_benar(): void
    {
        // Kata sandi saat ini salah -> ditolak.
        Livewire::actingAs($this->orangTua)
            ->test(AkunSaya::class)
            ->set('current_password', 'salah')
            ->set('password', 'sandibaru123')
            ->set('password_confirmation', 'sandibaru123')
            ->call('simpan')
            ->assertHasErrors(['current_password']);

        $this->assertTrue(Hash::check('password123', $this->orangTua->fresh()->password));

        // Kata sandi saat ini benar -> berhasil diubah.
        Livewire::actingAs($this->orangTua)
            ->test(AkunSaya::class)
            ->set('current_password', 'password123')
            ->set('password', 'sandibaru123')
            ->set('password_confirmation', 'sandibaru123')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('sandibaru123', $this->orangTua->fresh()->password));
    }
}
