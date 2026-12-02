<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Register;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_halaman_registrasi_dapat_dibuka_oleh_tamu(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar Akun Baru')
            ->assertSee('Nama Lengkap')
            ->assertSee('Alamat Email')
            ->assertSee('Kata Sandi');
    }

    public function test_pengguna_yang_sudah_login_diarahkan_ke_dashboard(): void
    {
        $user = User::factory()->create()->assignRole('orang_tua');

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_orang_tua_berhasil_registrasi_dan_otomatis_login(): void
    {
        Livewire::test(Register::class)
            ->set('nama', 'Budi Santoso')
            ->set('email', 'Budi.Baru@titipanak.test')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user = User::where('email', 'budi.baru@titipanak.test')->firstOrFail();
        $this->assertSame('Budi Santoso', $user->nama);
        $this->assertTrue($user->aktif);
        $this->assertNotNull($user->terakhir_login);
        $this->assertTrue($user->hasRole('orang_tua'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('pengasuh'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_validasi_kolom_wajib_email_duplikat_dan_kata_sandi(): void
    {
        User::factory()->create(['email' => 'terdaftar@titipanak.test']);

        Livewire::test(Register::class)
            ->call('register')
            ->assertHasErrors(['nama', 'email', 'password']);

        Livewire::test(Register::class)
            ->set('nama', 'Ortu Uji')
            ->set('email', 'terdaftar@titipanak.test')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('register')
            ->assertHasErrors(['email']);

        Livewire::test(Register::class)
            ->set('nama', 'Ortu Uji')
            ->set('email', 'baru@titipanak.test')
            ->set('password', 'pendek')
            ->set('password_confirmation', 'tidak-sama')
            ->call('register')
            ->assertHasErrors(['password']);

        $this->assertGuest();
    }
}
