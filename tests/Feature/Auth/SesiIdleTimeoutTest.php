<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesiIdleTimeoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_pengguna_aktif_dalam_batas_waktu_tetap_login(): void
    {
        config(['titipanak.idle_timeout_minutes' => 30]);
        $user = User::factory()->create()->assignRole('admin');

        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->timestamp])
            ->get(route('dashboard'))
            ->assertOk();

        // 29 menit kemudian masih dalam batas waktu.
        Carbon::setTestNow('2026-12-01 10:29:00');
        $this->get(route('dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(now()->timestamp, session('last_activity_at'));
    }

    public function test_sesi_berakhir_otomatis_jika_tidak_aktif_melebihi_batas(): void
    {
        config(['titipanak.idle_timeout_minutes' => 30]);
        $user = User::factory()->create()->assignRole('pengasuh');

        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->timestamp])
            ->get(route('dashboard'))
            ->assertOk();

        // 30 menit 1 detik tanpa aktivitas -> sesi berakhir otomatis.
        Carbon::setTestNow('2026-12-01 10:30:01');
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning');

        $this->assertGuest();
    }

    public function test_tamu_tidak_terpengaruh_middleware_idle_timeout(): void
    {
        config(['titipanak.idle_timeout_minutes' => 30]);

        $this->get(route('login'))->assertOk();
        $this->assertGuest();
    }
}
