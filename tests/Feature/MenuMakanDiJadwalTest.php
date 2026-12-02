<?php

namespace Tests\Feature;

use App\Models\JadwalKegiatan;
use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use App\Models\MenuMakan;
use App\Models\User;
use App\Support\MenuHarian;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatAnak;
use Tests\TestCase;

/** Menu makan (PBI-06) tampil di jadwal kegiatan Pengasuh dan jadwal anak Orang Tua (PBI-15). */
class MenuMakanDiJadwalTest extends TestCase
{
    use MembuatAnak, RefreshDatabase;

    private User $siti;

    private User $ibu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['titipanak.dev_switcher' => false]);
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(today()->setTime(9, 0));

        $batita = KelompokUsia::create(['nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12]);
        $this->siti = User::factory()->create(['nama' => 'Siti Rahmawati'])->assignRole('pengasuh');
        $this->ibu = User::factory()->create()->assignRole('orang_tua');
        $this->buatAnak('Kayla', $batita, orangTua: $this->ibu);

        $hari = today()->dayOfWeekIso;
        JadwalShift::create(['pengasuh_id' => $this->siti->id, 'kelompok_usia_id' => $batita->id, 'hari' => $hari, 'jam_mulai' => '07:00:00', 'jam_selesai' => '15:00:00']);
        foreach ([
            ['Sarapan', 'makan', '07:30:00', '08:00:00'],
            ['Bermain bebas', 'bermain', '08:00:00', '09:30:00'],
            ['Makan siang', 'makan', '11:30:00', '12:30:00'],
            ['Makan', 'makan', '15:00:00', '15:30:00'],
        ] as [$nama, $jenis, $mulai, $selesai]) {
            JadwalKegiatan::create(['kelompok_usia_id' => $batita->id, 'nama_kegiatan' => $nama, 'jenis_kegiatan' => $jenis, 'hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai]);
        }

        $admin = User::factory()->create()->assignRole('admin');
        foreach ([['sarapan', 'Bubur Ayam'], ['makan_siang', 'Nasi Tim Ikan'], ['camilan', 'Puding Buah']] as [$waktu, $menu]) {
            MenuMakan::create(['tanggal' => today()->toDateString(), 'waktu_makan' => $waktu, 'nama_menu' => $menu, 'dibuat_oleh_id' => $admin->id]);
        }
        MenuMakan::create(['tanggal' => today()->addDay()->toDateString(), 'waktu_makan' => 'sarapan', 'nama_menu' => 'Menu Besok', 'dibuat_oleh_id' => $admin->id]);
    }

    public function test_menu_menempel_pada_kegiatan_makan_di_jadwal_pengasuh_dan_orang_tua(): void
    {
        foreach ([[$this->siti, 'pengasuh.jadwal-kegiatan'], [$this->ibu, 'orang-tua.jadwal-anak']] as [$user, $rute]) {
            $this->actingAs($user)
                ->get(route($rute))
                ->assertOk()
                // Urutan linimasa: menu muncul tepat di kegiatan makannya, bukan di kegiatan bermain.
                ->assertSeeInOrder(['Sarapan', 'Menu:', 'Bubur Ayam', 'Bermain bebas', 'Makan siang', 'Menu:', 'Nasi Tim Ikan', 'Makan', 'Menu:', 'Puding Buah'])
                ->assertSee('Menu makan hari ini')
                ->assertDontSee('Menu Besok');
        }
    }

    public function test_kegiatan_bukan_makan_tidak_diberi_menu(): void
    {
        $menu = MenuHarian::pada();
        $bermain = JadwalKegiatan::where('nama_kegiatan', 'Bermain bebas')->sole();
        $makanSore = JadwalKegiatan::where('nama_kegiatan', 'Makan')->sole();

        $this->assertNull(MenuHarian::untukKegiatan($menu, $bermain));
        $this->assertSame('Puding Buah', MenuHarian::untukKegiatan($menu, $makanSore)?->nama_menu);
    }
}
