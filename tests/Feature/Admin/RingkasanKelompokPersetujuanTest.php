<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\PendaftaranDetail;
use App\Models\Anak;
use App\Models\JadwalKegiatan;
use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use App\Models\MenuMakan;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Saat menetapkan kelompok usia, Admin melihat pengasuh (PBI-14), kegiatan (PBI-15),
 * dan menu makan (PBI-06) yang akan didapat anak di kelompok itu.
 */
class RingkasanKelompokPersetujuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_ringkasan_mengikuti_kelompok_yang_dipilih_admin(): void
    {
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(today()->setTime(9, 0));

        $admin = User::factory()->create()->assignRole('admin');
        $siti = User::factory()->create(['nama' => 'Siti Rahmawati'])->assignRole('pengasuh');
        $dewi = User::factory()->create(['nama' => 'Dewi Lestari'])->assignRole('pengasuh');
        $orangTua = User::factory()->create()->assignRole('orang_tua');
        $paket = PaketLayanan::create(['nama' => 'Full Day', 'harga' => 2500000, 'aktif' => true]);
        $batita = KelompokUsia::create(['nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12]);
        $toddler = KelompokUsia::create(['nama' => 'Toddler', 'usia_min_bulan' => 24, 'usia_maks_bulan' => 35, 'kapasitas' => 15]);

        $hari = today()->dayOfWeekIso;
        JadwalShift::create(['pengasuh_id' => $siti->id, 'kelompok_usia_id' => $batita->id, 'hari' => $hari, 'jam_mulai' => '07:00:00', 'jam_selesai' => '15:00:00']);
        JadwalShift::create(['pengasuh_id' => $dewi->id, 'kelompok_usia_id' => $toddler->id, 'hari' => $hari, 'jam_mulai' => '07:00:00', 'jam_selesai' => '15:00:00']);
        JadwalKegiatan::create(['kelompok_usia_id' => $batita->id, 'nama_kegiatan' => 'Bermain balok', 'jenis_kegiatan' => 'bermain', 'hari' => $hari, 'jam_mulai' => '08:00:00', 'jam_selesai' => '09:00:00']);
        MenuMakan::create(['tanggal' => today()->toDateString(), 'waktu_makan' => 'makan_siang', 'nama_menu' => 'Nasi Tim Ikan', 'dibuat_oleh_id' => $admin->id]);

        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $orangTua->id, 'paket_layanan_id' => $paket->id,
            'status' => 'menunggu_verifikasi', 'diajukan_pada' => now()->subDay(),
        ]);
        Anak::withoutEvents(fn () => Anak::create([
            'pendaftaran_id' => $pendaftaran->id, 'orang_tua_id' => $orangTua->id, 'nama_lengkap' => 'Zidan Alfarizi',
            'tanggal_lahir' => today()->subMonths(18)->subDays(3), 'jenis_kelamin' => 'L', 'status' => 'menunggu',
        ]));

        // Pilihan awal mengikuti usia (18 bulan → Batita).
        Livewire::actingAs($admin)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pendaftaran->id])
            ->assertSee('Yang akan didapat anak di kelompok Batita')
            ->assertSee('Siti Rahmawati')
            ->assertSee('Bermain balok')
            ->assertSee('Nasi Tim Ikan')
            ->assertDontSee('Dewi Lestari')
            // Admin mengganti kelompok: ringkasan ikut berganti.
            ->set('kelompok_usia_id', (string) $toddler->id)
            ->assertSee('Yang akan didapat anak di kelompok Toddler')
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Siti Rahmawati')
            ->assertSee('Belum ada jadwal kegiatan hari ini.')
            // Tanpa pilihan, ringkasan tidak tampil.
            ->set('kelompok_usia_id', '')
            ->assertDontSee('Yang akan didapat anak di kelompok');
    }

    public function test_kelompok_tanpa_pengasuh_diberi_peringatan(): void
    {
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create()->assignRole('admin');
        $kelompok = KelompokUsia::create(['nama' => 'Bayi', 'usia_min_bulan' => 3, 'usia_maks_bulan' => 11, 'kapasitas' => 8]);

        $this->actingAs($admin)
            ->blade('<x-ringkasan-kelompok :kelompok-id="$id" />', ['id' => $kelompok->id])
            ->assertSee('Belum ada pengasuh terjadwal untuk kelompok ini.')
            ->assertSee(route('admin.jadwal-shift.buat'), false);
    }
}
