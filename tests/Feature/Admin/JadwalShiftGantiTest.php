<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\JadwalShiftGanti;
use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatAnak;
use Tests\TestCase;

class JadwalShiftGantiTest extends TestCase
{
    use MembuatAnak, RefreshDatabase;

    public function test_pengganti_tampil_di_kalender_dan_mengambil_tanggung_jawab_hanya_di_tanggal_terpilih(): void
    {
        $this->withoutVite();
        config(['titipanak.dev_switcher' => false]);
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(today()->setTime(10, 30));
        $admin = User::factory()->create()->assignRole('admin');
        $siti = User::factory()->create(['nama' => 'Siti Rahmawati'])->assignRole('pengasuh');
        $dewi = User::factory()->create(['nama' => 'Dewi Lestari'])->assignRole('pengasuh');
        $sibuk = User::factory()->create(['nama' => 'Pengasuh Sedang Bertugas'])->assignRole('pengasuh');
        $ortu = User::factory()->create()->assignRole('orang_tua');
        $batita = KelompokUsia::create(['nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12]);
        $balita = KelompokUsia::create(['nama' => 'Balita', 'usia_min_bulan' => 24, 'usia_maks_bulan' => 35, 'kapasitas' => 12]);
        $this->buatAnak('Kayla', $batita, orangTua: $ortu);

        $shift = JadwalShift::create([
            'pengasuh_id' => $siti->id, 'kelompok_usia_id' => $batita->id, 'hari' => today()->dayOfWeekIso,
            'jam_mulai' => '07:00:00', 'jam_selesai' => '15:00:00',
        ]);
        JadwalShift::create([
            'pengasuh_id' => $sibuk->id, 'kelompok_usia_id' => $balita->id, 'hari' => today()->dayOfWeekIso,
            'jam_mulai' => '08:00:00', 'jam_selesai' => '12:00:00',
        ]);
        $tanggal = today()->toDateString();
        $parameter = ['jadwal' => $shift, 'tanggal' => $tanggal];
        $form = route('admin.jadwal-shift.ganti', $parameter);
        $this->actingAs($admin)->get(route('admin.jadwal-shift.index'))->assertSee($form);
        $this->get($form)->assertOk()->assertSee('Dewi Lestari')->assertDontSee('Pengasuh Sedang Bertugas');
        $this->get(route('admin.jadwal-shift.ganti', ['jadwal' => $shift, 'tanggal' => '2026-15-01']))->assertNotFound();

        Livewire::test(JadwalShiftGanti::class, $parameter)
            ->set('pengasuhId', (string) $sibuk->id)->call('simpan')->assertHasErrors(['pengasuhId'])
            ->set('pengasuhId', (string) $dewi->id)->call('simpan')
            ->assertRedirect(route('admin.jadwal-shift.index', ['tanggal' => $tanggal]));

        $this->get(route('admin.jadwal-shift.index'))->assertSee('Dewi Lestari')->assertSee('Pengganti hari ini');
        $this->actingAs($dewi)->get(route('pengasuh.jadwal-saya'))->assertSee('Kayla');
        $this->get(route('pengasuh.presensi'))->assertSee('Kayla');
        $this->actingAs($siti)->get(route('pengasuh.presensi'))->assertDontSee('Kayla');
        $this->actingAs($ortu)->get(route('orang-tua.jadwal-anak'))->assertSee('Dewi Lestari')->assertDontSee('Siti Rahmawati');
        $this->get($form)->assertForbidden();

        // Sesi lama berakhir karena tidak aktif (PK4-36), jadi orang tua masuk lagi minggu berikutnya.
        $this->travel(7)->days();
        $this->flushSession();
        $this->actingAs($ortu)->get(route('orang-tua.jadwal-anak'))->assertSee('Siti Rahmawati')->assertDontSee('Dewi Lestari');
        $this->travelTo(today()->subWeek()->setTime(10, 30));
        $this->actingAs($admin);
        Livewire::test(JadwalShiftGanti::class, $parameter)->call('pakaiPengasuhRutin')->assertHasNoErrors();
        $this->assertDatabaseCount('pengganti_jadwal_shift', 0);
    }
}
