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

    private function isiForm(array $override = []): array
    {
        return $override + [
            'nama' => 'Budi Santoso',
            'email' => 'Budi.Baru@titipanak.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'no_hp' => '081310000099',
            'alamat' => 'Jl. Dago No. 101, Bandung',
            'pekerjaan' => 'Karyawan Swasta',
            'kontak_darurat' => 'Rina Santoso - 081399990001',
        ];
    }

    public function test_halaman_registrasi_dapat_dibuka_oleh_tamu(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar Akun Baru')
            ->assertSee('Nama Lengkap')
            ->assertSee('No. HP')
            ->assertSee('Pekerjaan')
            ->assertSee('Kontak Darurat')
            ->assertSee('Alamat Lengkap')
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

    public function test_orang_tua_berhasil_registrasi_beserta_profil_dan_otomatis_login(): void
    {
        Livewire::test(Register::class)
            ->set($this->isiForm())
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

        $this->assertDatabaseHas('profil_orang_tua', [
            'pengguna_id' => $user->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081310000099',
            'alamat' => 'Jl. Dago No. 101, Bandung',
            'pekerjaan' => 'Karyawan Swasta',
            'kontak_darurat' => 'Rina Santoso - 081399990001',
        ]);
    }

    public function test_validasi_kolom_wajib_profil_email_duplikat_dan_kata_sandi(): void
    {
        User::factory()->create(['email' => 'terdaftar@titipanak.test']);

        Livewire::test(Register::class)
            ->call('register')
            ->assertHasErrors(['nama', 'email', 'password', 'no_hp', 'alamat', 'pekerjaan', 'kontak_darurat']);

        Livewire::test(Register::class)
            ->set($this->isiForm(['email' => 'terdaftar@titipanak.test']))
            ->call('register')
            ->assertHasErrors(['email']);

        Livewire::test(Register::class)
            ->set($this->isiForm(['no_hp' => '0812']))
            ->call('register')
            ->assertHasErrors(['no_hp']);

        Livewire::test(Register::class)
            ->set($this->isiForm([
                'email' => 'baru@titipanak.test',
                'password' => 'pendek',
                'password_confirmation' => 'tidak-sama',
            ]))
            ->call('register')
            ->assertHasErrors(['password']);

        $this->assertGuest();
        $this->assertDatabaseCount('profil_orang_tua', 0);
    }
}
