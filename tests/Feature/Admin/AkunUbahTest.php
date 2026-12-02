<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AkunUbah;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AkunUbahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['nama' => 'Admin Utama'])->assignRole('admin');
        $this->target = User::factory()->create([
            'nama' => 'Siti Lama',
            'email' => 'siti.lama@titipanak.test',
            'aktif' => true,
        ])->assignRole('pengasuh');
    }

    public function test_admin_dapat_membuka_halaman_ubah_akun(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.akun.ubah', $this->target))
            ->assertOk()
            ->assertSee('Ubah Akun Pengguna')
            ->assertSee('Siti Lama')
            ->assertSee('siti.lama@titipanak.test');
    }

    public function test_non_admin_ditolak(): void
    {
        $this->actingAs($this->target)->get(route('admin.akun.ubah', $this->target))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.akun.ubah', $this->target))->assertRedirect(route('login'));
    }

    public function test_admin_dapat_mengubah_email_peran_dan_status_aktif(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunUbah::class, ['user' => $this->target])
            ->set('nama', 'Siti Baru')
            ->set('email', 'siti.baru@titipanak.test')
            ->set('role', 'orang_tua')
            ->set('aktif', false)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.akun.index'));

        $this->target->refresh();
        $this->assertSame('Siti Baru', $this->target->nama);
        $this->assertSame('siti.baru@titipanak.test', $this->target->email);
        $this->assertFalse($this->target->aktif);
        $this->assertTrue($this->target->hasRole('orang_tua'));
        $this->assertFalse($this->target->hasRole('pengasuh'));
    }

    public function test_email_sama_dengan_milik_sendiri_diizinkan_tetapi_milik_orang_lain_ditolak(): void
    {
        User::factory()->create(['email' => 'oranglain@titipanak.test']);

        // Email milik akun lain ditolak.
        Livewire::actingAs($this->admin)
            ->test(AkunUbah::class, ['user' => $this->target])
            ->set('email', 'oranglain@titipanak.test')
            ->call('simpan')
            ->assertHasErrors(['email']);

        // Email tidak berubah (tetap milik sendiri) tetap valid.
        Livewire::actingAs($this->admin)
            ->test(AkunUbah::class, ['user' => $this->target])
            ->set('role', 'orang_tua')
            ->call('simpan')
            ->assertHasNoErrors();
    }

    public function test_admin_tidak_dapat_menonaktifkan_atau_mengubah_peran_akunnya_sendiri(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunUbah::class, ['user' => $this->admin])
            ->set('aktif', false)
            ->call('simpan')
            ->assertHasErrors(['aktif']);

        Livewire::actingAs($this->admin)
            ->test(AkunUbah::class, ['user' => $this->admin])
            ->set('aktif', true)
            ->set('role', 'pengasuh')
            ->call('simpan')
            ->assertHasErrors(['role']);

        $this->admin->refresh();
        $this->assertTrue($this->admin->aktif);
        $this->assertTrue($this->admin->hasRole('admin'));
    }

    public function test_admin_dapat_mengubah_kata_sandi_opsional(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AkunUbah::class, ['user' => $this->target])
            ->set('password', 'sandibaru123')
            ->set('password_confirmation', 'sandibaru123')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('sandibaru123', $this->target->fresh()->password));
    }
}
