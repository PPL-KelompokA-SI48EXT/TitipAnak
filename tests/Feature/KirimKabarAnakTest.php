<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\OrangTua\NotifikasiKabarAnak;
use App\Livewire\Pengasuh\KirimKabarAnak;
use App\Models\JadwalShift;
use App\Models\KabarAnak;
use App\Models\Kehadiran;
use App\Models\KelompokUsia;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MembuatAnak;
use Tests\TestCase;

class KirimKabarAnakTest extends TestCase
{
    use MembuatAnak, RefreshDatabase;

    private User $pengasuh;

    private User $orangTua;

    private KelompokUsia $kelompok;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(today()->setTime(10, 30));
        $this->pengasuh = User::factory()->create()->assignRole('pengasuh');
        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->kelompok = KelompokUsia::create(['nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12]);
        JadwalShift::create([
            'pengasuh_id' => $this->pengasuh->id,
            'kelompok_usia_id' => $this->kelompok->id,
            'hari' => today()->dayOfWeekIso,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '15:00:00',
        ]);
    }

    public function test_kabar_aktivitas_muncul_di_kabar_hari_ini_dan_notifikasi(): void
    {
        $anak = $this->buatAnak('Kayla', $this->kelompok, orangTua: $this->orangTua);

        $this->actingAs($this->pengasuh)->get(route('pengasuh.kirim-kabar-anak'))->assertOk()->assertSee('Kayla');
        Livewire::test(KirimKabarAnak::class)
            ->set('anakId', (string) $anak->id)
            ->set('judul', 'Sedang bermain balok')
            ->call('kirim')
            ->assertHasNoErrors();

        $kabar = KabarAnak::sole();
        $this->assertDatabaseCount('laporan_insiden', 0);
        $this->actingAs($this->orangTua)->get(route('orang-tua.kabar-hari-ini'))
            ->assertSee('Aktivitas dicatat Pengasuh')
            ->assertSee('Sedang bermain balok');
        Livewire::test(NotifikasiKabarAnak::class)
            ->assertSee('1 belum dibaca')
            ->call('buka', $kabar->id)
            ->assertRedirect(route('orang-tua.kabar-hari-ini', ['pembaruan' => $kabar->id]));

        $this->assertNotNull($kabar->fresh()->dibaca_pada);
        Livewire::test(NotifikasiKabarAnak::class)->assertSee('0 belum dibaca')->assertSee('Sedang bermain balok');

        // Sesi lama berakhir karena tidak aktif (PK4-36), jadi orang tua masuk lagi keesokan harinya.
        $this->travel(1)->day();
        $this->flushSession();
        $this->actingAs($this->orangTua)->get(route('orang-tua.kabar-hari-ini', ['pembaruan' => $kabar->id]))
            ->assertOk()
            ->assertSee('Kabar Kayla dari Pengasuh')
            ->assertSee('Sedang bermain balok');
    }

    public function test_insiden_masuk_ke_laporan_dan_foto_hanya_dapat_diakses_orang_tua_anak(): void
    {
        Storage::fake('local');
        $anak = $this->buatAnak('Kayla', $this->kelompok, orangTua: $this->orangTua);
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');

        $this->actingAs($this->pengasuh);
        Livewire::test(KirimKabarAnak::class)
            ->set('anakId', (string) $anak->id)
            ->set('jenis', 'insiden')
            ->set('judul', 'Terjatuh saat bermain')
            ->set('catatan', 'Lutut tergores.')
            ->set('tindakan', 'Luka dibersihkan dan ditutup.')
            ->set('kondisi', 'Kayla sudah lebih tenang.')
            ->set('jamKejadian', '10:15')
            ->set('foto', UploadedFile::fake()->image('foto.png'))
            ->call('kirim')
            ->assertHasNoErrors();

        $kabar = KabarAnak::sole();
        $this->assertDatabaseHas('laporan_insiden', [
            'id' => $kabar->laporan_insiden_id,
            'anak_id' => $anak->id,
            'tindakan' => 'Luka dibersihkan dan ditutup.',
        ]);
        Storage::disk('local')->assertExists($kabar->path_foto);
        Storage::disk('public')->assertMissing($kabar->path_foto);

        $detail = route('orang-tua.kabar-hari-ini', ['pembaruan' => $kabar->id]);
        $foto = route('orang-tua.kabar-anak.foto', $kabar);
        $this->actingAs($orangTuaLain)->get($detail)->assertNotFound();
        $this->get($foto)->assertNotFound();
        Livewire::test(NotifikasiKabarAnak::class)->assertDontSee('Terjatuh saat bermain')->call('buka', $kabar->id)->assertStatus(404);
        $this->assertNull($kabar->fresh()->dibaca_pada);

        $this->actingAs($this->orangTua)->get($detail)
            ->assertOk()
            ->assertSee('Penting · Insiden')
            ->assertSee('10:15')
            ->assertSee('Luka dibersihkan dan ditutup.')
            ->assertSee($foto);
        $this->get($foto)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        Livewire::test(NotifikasiKabarAnak::class)->assertSee('Penting · Insiden');
    }

    public function test_pengasuh_tidak_bisa_mengirim_kabar_untuk_anak_di_luar_shift(): void
    {
        $anak = $this->buatAnak('Citra', null, orangTua: $this->orangTua);

        $this->actingAs($this->pengasuh);
        Livewire::test(KirimKabarAnak::class)
            ->set('anakId', (string) $anak->id)
            ->set('judul', 'Sedang tidur')
            ->call('kirim')
            ->assertForbidden();

        $this->assertDatabaseCount('kabar_anak', 0);
        $this->actingAs($this->orangTua)->get(route('pengasuh.kirim-kabar-anak'))->assertForbidden();
    }

    public function test_kirim_dari_kartu_anak_kembali_ke_presensi_dan_tampil_di_dashboard_orang_tua(): void
    {
        $anak = $this->buatAnak('Kayla', $this->kelompok, orangTua: $this->orangTua);
        Kehadiran::create([
            'anak_id' => $anak->id,
            'tanggal' => today()->toDateString(),
            'check_in_oleh_id' => $this->pengasuh->id,
            'check_in_pada' => today()->setTime(8, 0),
        ]);
        $parameter = ['anak' => $anak->id, 'dari' => 'presensi'];
        $this->actingAs($this->pengasuh)->get(route('pengasuh.presensi'))
            ->assertSee(route('pengasuh.kirim-kabar-anak', $parameter));
        $this->get(route('pengasuh.kirim-kabar-anak', $parameter))
            ->assertOk()->assertSee('Untuk orang tua Kayla')->assertDontSee('Pilih anak');

        Livewire::withQueryParams($parameter)->test(KirimKabarAnak::class)
            ->call('pilihAktivitas', 'Sedang tidur')
            ->call('kirim')
            ->assertRedirect(route('pengasuh.presensi').'#anak-'.$anak->id);

        $this->get(route('pengasuh.presensi'))->assertSee('Kabar sudah dikirim ke orang tua Kayla.');
        $this->actingAs($this->orangTua)->get(route('dashboard'))->assertSee('Sedang tidur');
        $this->get(route('orang-tua.kabar-hari-ini'))
            ->assertSeeInOrder(['Linimasa hari ini', 'Sedang tidur', 'Tiba di daycare', 'Rencana kegiatan hari ini']);
    }

    public function test_perkembangan_masuk_ke_insiden_yang_sama_dan_ditampilkan_lebih_dulu(): void
    {
        $anak = $this->buatAnak('Kayla', $this->kelompok, orangTua: $this->orangTua);
        $pengasuhLain = User::factory()->create()->assignRole('pengasuh');

        $this->actingAs($this->pengasuh);
        Livewire::test(KirimKabarAnak::class)
            ->set('anakId', (string) $anak->id)->set('jenis', 'insiden')->set('judul', 'Jatuh saat bermain')
            ->set('catatan', 'Lutut tergores.')->set('tindakan', 'Luka dibersihkan.')->set('kondisi', 'Kayla masih menangis.')
            ->call('kirim')->assertHasNoErrors();

        $awal = KabarAnak::sole();
        $url = route('pengasuh.kirim-kabar-anak', ['insiden' => $awal->laporan_insiden_id]);
        $this->get(route('pengasuh.laporan-insiden.index'))->assertSee($url)->assertSee('Kirim perkembangan');
        $this->actingAs($pengasuhLain)->get($url)->assertNotFound();
        $this->actingAs($this->pengasuh)->get($url)->assertOk()->assertSee('Kirim perkembangan');

        $this->travel(20)->minutes();
        Livewire::withQueryParams(['insiden' => $awal->laporan_insiden_id])->test(KirimKabarAnak::class)
            ->assertSet('judul', 'Perkembangan kondisi')->set('judul', 'Kayla kembali bermain')
            ->set('kondisi', 'Kayla sudah tenang.')->set('tindakan', 'Lutut diperiksa kembali.')
            ->call('kirim')->assertHasNoErrors();

        $baru = KabarAnak::latest('id')->firstOrFail();
        $this->assertDatabaseCount('laporan_insiden', 1);
        $this->assertSame($awal->laporan_insiden_id, $baru->laporan_insiden_id);
        $this->assertNull($baru->catatan);
        $this->get(route('pengasuh.laporan-insiden.index'))->assertSee('Perkembangan yang dikirim')->assertSee('Kayla sudah tenang.');
        $detail = route('orang-tua.kabar-hari-ini', ['pembaruan' => $awal->id]);
        $this->actingAs($this->orangTua)->get($detail)
            ->assertSeeInOrder(['Kayla sudah tenang.', 'Lutut diperiksa kembali.', 'Lihat riwayat insiden', 'Kayla masih menangis.']);

        Livewire::test(Dashboard::class)->assertSee('Kabar penting tentang Kayla')
            ->call('bukaKabar', $baru->id)->assertRedirect(route('orang-tua.kabar-hari-ini', ['pembaruan' => $baru->id]));
        $this->assertNotNull($baru->fresh()->dibaca_pada);
    }
}
