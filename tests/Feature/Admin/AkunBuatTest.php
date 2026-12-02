<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AkunBuat;
use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AkunBuatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');
    }

    private function isiForm(array $override = []): array
    {
        return $override + [
            'nama' => 'Pengasuh Baru',
            'email' => 'pengasuh.baru@titipanak.test',
            'role' => 'pengasuh',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'aktif' => true,
        ];
    }

    public function test_admin_dapat_membuka_halaman_buat_akun(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.akun.buat'))
            ->assertOk()
            ->assertSee('Buat Akun Pengguna')
            ->assertSee('Pengasuh')
            ->assertSee('Orang Tua');
    }

    public function test_non_admin_ditolak(): void
    {
        $pengasuh = User::factory()->create()->assignRole('pengasuh');
        $ortu = User::factory()->create()->assignRole('orang_tua');

        $this->actingAs($pengasuh)->get(route('admin.akun.buat'))->assertForbidden();
        $this->actingAs($ortu)->get(route('admin.akun.buat'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.akun.buat'))->assertRedirect(route('login'));
    }

    public function test_admin_membuat_akun_pengasuh_dan_bisa_dipakai_login(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunBuat::class)
            ->set($this->isiForm())
            ->call('simpan')
            ->assertHasNoErrors();

        $user = User::where('email', 'pengasuh.baru@titipanak.test')->firstOrFail();
        $this->assertSame('Pengasuh Baru', $user->nama);
        $this->assertTrue($user->aktif);
        $this->assertTrue($user->hasRole('pengasuh'));

        // Pastikan akun yang baru dibuat dapat langsung masuk lewat halaman login.
        auth()->logout();
        Livewire::test(Login::class)
            ->set('email', 'pengasuh.baru@titipanak.test')
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_membuat_akun_orang_tua_dan_bisa_dipakai_login(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunBuat::class)
            ->set($this->isiForm([
                'nama' => 'Orang Tua Baru',
                'email' => 'ortu.baru@titipanak.test',
                'role' => 'orang_tua',
            ]))
            ->call('simpan')
            ->assertHasNoErrors();

        $user = User::where('email', 'ortu.baru@titipanak.test')->firstOrFail();
        $this->assertTrue($user->hasRole('orang_tua'));

        auth()->logout();
        Livewire::test(Login::class)
            ->set('email', 'ortu.baru@titipanak.test')
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_dapat_membuat_akun_nonaktif(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunBuat::class)
            ->set($this->isiForm([
                'email' => 'nonaktif.baru@titipanak.test',
                'aktif' => false,
            ]))
            ->call('simpan')
            ->assertHasNoErrors();

        $user = User::where('email', 'nonaktif.baru@titipanak.test')->firstOrFail();
        $this->assertFalse($user->aktif);
    }

    public function test_validasi_kolom_wajib_duplikat_email_dan_peran(): void
    {
        User::factory()->create(['email' => 'sudahada@titipanak.test']);

        Livewire::actingAs($this->admin)
            ->test(AkunBuat::class)
            ->call('simpan')
            ->assertHasErrors(['nama', 'email', 'role', 'password']);

        Livewire::actingAs($this->admin)
            ->test(AkunBuat::class)
            ->set($this->isiForm(['email' => 'sudahada@titipanak.test']))
            ->call('simpan')
            ->assertHasErrors(['email']);

        Livewire::actingAs($this->admin)
            ->test(AkunBuat::class)
            ->set($this->isiForm(['role' => 'admin']))
            ->call('simpan')
            ->assertHasErrors(['role']);

        Livewire::actingAs($this->admin)
            ->test(AkunBuat::class)
            ->set($this->isiForm([
                'password' => 'pendek',
                'password_confirmation' => 'tidak-sama',
            ]))
            ->call('simpan')
            ->assertHasErrors(['password']);
    }

    public function test_pengguna_tanpa_izin_kelola_akun_ditolak_saat_simpan(): void
    {
        $pengasuh = User::factory()->create()->assignRole('pengasuh');

        Livewire::actingAs($pengasuh)
            ->test(AkunBuat::class)
            ->set($this->isiForm())
            ->call('simpan')
            ->assertForbidden();
    }
}
