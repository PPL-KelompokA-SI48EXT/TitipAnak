<?php

namespace Tests\Feature;

use App\Models\JadwalKegiatan;
use App\Models\JadwalShift;
use App\Models\Kehadiran;
use App\Models\KelompokUsia;
use App\Models\LaporanHarian;
use App\Models\MenuMakan;
use App\Models\Pengumuman;
use App\Models\Tagihan;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatAnak;
use Tests\TestCase;

/** PBI-20: dashboard per peran (Admin, Pengasuh, Orang Tua). */
class DashboardPerPeranTest extends TestCase
{
    use MembuatAnak;
    use RefreshDatabase;

    private KelompokUsia $batita;

    private User $siti;

    private User $ibu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['titipanak.dev_switcher' => false]);
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow(today()->setTime(10, 30));

        $this->batita = KelompokUsia::create(['nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12]);
        $this->siti = User::factory()->create(['nama' => 'Siti Pengasuh'])->assignRole('pengasuh');
        $this->ibu = User::factory()->create(['nama' => 'Ibu Aisyah'])->assignRole('orang_tua');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function datang($anak, string $jam = '07:15', ?string $pulang = null, ?string $penjemput = null): Kehadiran
    {
        $tgl = today()->toDateString();

        return Kehadiran::create([
            'anak_id' => $anak->id, 'tanggal' => $tgl, 'check_in_pada' => "$tgl $jam:00", 'kondisi_check_in' => 'Sehat dan ceria',
            'check_in_oleh_id' => $this->siti->id, 'check_out_pada' => $pulang ? "$tgl $pulang:00" : null,
            'check_out_oleh_id' => $pulang ? $this->siti->id : null, 'nama_penjemput' => $penjemput,
        ]);
    }

    private function tagihan($anak, string $status = 'belum_lunas', float $jumlah = 1500000, ?string $jatuhTempo = null): void
    {
        Tagihan::create([
            'pendaftaran_id' => $anak->pendaftaran_id, 'nomor_tagihan' => 'INV-'.uniqid(), 'jumlah' => $jumlah, 'status' => $status,
            'diterbitkan_pada' => now(), 'jatuh_tempo' => $jatuhTempo ?? today()->addDays(7)->toDateString(),
        ]);
    }

    // ---------- Admin ----------

    public function test_dashboard_admin_menampilkan_angka_ringkasan(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $a = $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);
        $b = $this->buatAnak('Bagas Pratama', $this->batita, 'aktif');
        $this->buatAnak('Anak Nonaktif', $this->batita, 'nonaktif');
        $this->datang($a, '07:15');
        $this->datang($b, '07:30', '09:50', 'Budi');
        $this->tagihan($a, 'belum_lunas', 1500000);
        $this->tagihan($b, 'lunas', 999000);
        DB::table('pendaftaran')->where('id', $a->pendaftaran_id)->update(['status' => 'menunggu_verifikasi']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Anak aktif', '2'])
            ->assertSee('Hadir hari ini')
            ->assertSee('dari 2 anak aktif')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Tagihan belum lunas')
            ->assertSee('Rp 1.500.000')
            ->assertDontSee('Rp 999.000')
            ->assertSee(route('admin.pendaftaran.index'), false)
            ->assertSee(route('admin.tagihan.index'), false)
            ->assertSee(route('admin.kehadiran.rekap'), false);
    }

    public function test_dashboard_admin_rincian_per_kelompok_dan_perlu_tindakan(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $a = $this->buatAnak('Aisyah Putri', $this->batita, 'aktif');
        $this->buatAnak('Bagas Pratama', $this->batita, 'aktif');
        $this->datang($a);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertSee('Batita')
            ->assertSee('1 hadir · 0 dijemput · 1 belum datang · 2 anak')
            ->assertSeeHtml('<b class="text-base">1</b> anak masih di daycare (belum dijemput)')
            ->assertSee('Kehadiran 7 hari terakhir');
    }

    public function test_dashboard_admin_kosong_menampilkan_pesan_beres(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Semua beres')
            ->assertSee('Belum ada anak aktif di kelompok usia mana pun.');
    }

    // ---------- Pengasuh ----------

    public function test_dashboard_pengasuh_menampilkan_shift_anak_dan_status(): void
    {
        $hadir = $this->buatAnak('Aisyah Putri', $this->batita, 'aktif');
        $belum = $this->buatAnak('Bagas Pratama', $this->batita, 'aktif');
        $pulang = $this->buatAnak('Citra Lestari', $this->batita, 'aktif');
        $this->datang($hadir, '07:15');
        $this->datang($pulang, '07:20', '09:50', 'Budi');
        JadwalShift::create(['pengasuh_id' => $this->siti->id, 'kelompok_usia_id' => $this->batita->id, 'hari' => today()->dayOfWeekIso, 'jam_mulai' => '07:00:00', 'jam_selesai' => '15:00:00']);
        JadwalKegiatan::create(['kelompok_usia_id' => $this->batita->id, 'nama_kegiatan' => 'Bermain balok', 'jenis_kegiatan' => 'bermain', 'hari' => null, 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);

        $this->actingAs($this->siti)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('07:00–15:00')
            ->assertSee('Aisyah Putri')
            ->assertSee('Bagas Pratama')
            ->assertSee('Citra Lestari')
            ->assertSee('Belum datang')
            ->assertSee('Sudah dijemput')
            ->assertSee('Datang 07:15')
            ->assertSee('Pulang 09:50')
            ->assertSee('Bermain balok')
            ->assertSee(route('pengasuh.presensi'), false);
        $this->assertNotNull($belum);
    }

    public function test_dashboard_pengasuh_tanpa_shift_hanya_pesan_libur_tanpa_anak_orang_lain(): void
    {
        $this->buatAnak('Anak Kelompok Lain', $this->batita, 'aktif');

        $this->actingAs($this->siti)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Libur')
            ->assertSee('Anda tidak bertugas hari ini.')
            ->assertSee('Belum ada anak yang menjadi tanggung jawab Anda hari ini.')
            ->assertDontSee('Anak Kelompok Lain');
    }

    // ---------- Orang tua ----------

    public function test_dashboard_orang_tua_menampilkan_kabar_tagihan_dan_pendaftaran(): void
    {
        $anak = $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);
        $this->datang($anak, '07:15');
        $this->tagihan($anak, 'belum_lunas', 2000000, today()->subDays(2)->toDateString());

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kabar anak hari ini')
            ->assertSee('Aisyah Putri')
            ->assertSee('Sedang di daycare')
            ->assertSee('Tiba 07:15')
            ->assertSee('Rp 2.000.000')
            ->assertSee('1 tagihan sudah lewat jatuh tempo')
            ->assertSee('1 disetujui')
            ->assertSee('Belum ada pengumuman dari daycare.')
            ->assertDontSee('Segera hadir')
            ->assertSee(route('orang-tua.kabar-hari-ini'), false)
            ->assertSee(route('orang-tua.tagihan.index'), false);
    }

    public function test_dashboard_orang_tua_tidak_memuat_data_orang_lain(): void
    {
        $ibuLain = User::factory()->create()->assignRole('orang_tua');
        $anakLain = $this->buatAnak('Anak Orang Lain', $this->batita, 'aktif', $ibuLain);
        $this->datang($anakLain, '08:45', '09:40', 'Penjemput Rahasia');
        $this->tagihan($anakLain, 'belum_lunas', 7777000);

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada anak yang aktif')
            ->assertDontSee('Anak Orang Lain')
            ->assertDontSee('Rp 7.777.000')
            ->assertDontSee('Penjemput Rahasia');
    }

    public function test_dashboard_orang_tua_baru_tanpa_apa_pun_menampilkan_keadaan_kosong(): void
    {
        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('belum ada pendaftaran')
            ->assertSee('Tidak ada yang perlu Anda urus saat ini.');
    }

    private function laporan($anak, string $tanggal, array $isi = [], array $foto = []): LaporanHarian
    {
        $laporan = LaporanHarian::create([
            'anak_id' => $anak->id, 'pengasuh_id' => $this->siti->id, 'tanggal' => $tanggal,
            'status_makan' => 'baik', 'durasi_tidur_menit' => 75, 'suasana_hati' => 'ceria',
            'catatan_aktivitas' => 'Bermain balok bersama teman.', ...$isi,
        ]);
        foreach ($foto as $keterangan) {
            $laporan->lampiran()->create([
                'path_file' => 'https://contoh.test/'.md5($keterangan).'.png', 'tipe_mime' => 'image/png',
                'ukuran_file' => 120000, 'keterangan' => $keterangan,
            ]);
        }

        return $laporan;
    }

    public function test_dashboard_orang_tua_menampilkan_laporan_dan_foto_terbaru(): void
    {
        $aisyah = $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);
        $rafi = $this->buatAnak('Rafi Pratama', $this->batita, 'aktif', $this->ibu);
        $this->laporan($aisyah, today()->subDays(3)->toDateString(), ['catatan_aktivitas' => 'Laporan lama Aisyah']);
        $this->laporan($aisyah, today()->toDateString(), ['suasana_hati' => 'tenang'], ['Mewarnai gambar buah']);
        $this->laporan($rafi, today()->subDay()->toDateString(), ['status_makan' => 'sebagian', 'durasi_tidur_menit' => 90], ['Bernyanyi bersama']);
        // Laporan bertanggal setelah hari ini tidak boleh dianggap terbaru.
        $this->laporan($rafi, today()->addDay()->toDateString(), ['catatan_aktivitas' => 'Laporan masa depan'], ['Foto masa depan']);

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Laporan terbaru')
            ->assertSee('Suasana hati: Tenang')
            ->assertSee('Makan: Sebagian')
            ->assertSee('Tidur: 1 j 30 m')
            ->assertSee('Siti Pengasuh')
            ->assertSee('Hari ini')
            ->assertSee('Kemarin')
            ->assertDontSee('Laporan lama Aisyah')
            ->assertDontSee('Laporan masa depan')
            ->assertSee('Foto kegiatan terbaru')
            ->assertSeeInOrder(['Mewarnai gambar buah', 'Bernyanyi bersama'])
            ->assertDontSee('Foto masa depan')
            ->assertSee(route('orang-tua.laporan-anak.index', ['anakId' => $aisyah->id, 'tanggal' => today()->toDateString()]))
            ->assertDontSee('Segera hadir. Laporan', false);
    }

    public function test_dashboard_orang_tua_tanpa_laporan_menampilkan_keadaan_kosong(): void
    {
        $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada laporan harian dari pengasuh.')
            ->assertSee('Belum ada foto kegiatan.');
    }

    public function test_dashboard_orang_tua_tidak_memuat_laporan_dan_foto_anak_lain(): void
    {
        $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);
        $anakLain = $this->buatAnak('Anak Orang Lain', $this->batita, 'aktif', User::factory()->create()->assignRole('orang_tua'));
        $this->laporan($anakLain, today()->toDateString(), ['catatan_aktivitas' => 'Aktivitas Rahasia'], ['Foto Rahasia']);

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Aktivitas Rahasia')
            ->assertDontSee('Foto Rahasia')
            ->assertSee('Belum ada foto kegiatan.');
    }

    private function pengumuman(string $judul, string $status = 'terbit', ?Carbon $terbit = null): void
    {
        $admin = User::query()->role('admin')->first() ?? User::factory()->create()->assignRole('admin');
        Pengumuman::create([
            'judul' => $judul, 'isi' => "Isi $judul", 'status' => $status,
            'terbit_pada' => $status === 'terbit' ? ($terbit ?? now()) : null, 'dibuat_oleh_id' => $admin->id,
        ]);
    }

    public function test_dashboard_menampilkan_tiga_pengumuman_terbit_terbaru_untuk_pengasuh_dan_orang_tua(): void
    {
        $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);
        $this->pengumuman('Libur Natal', terbit: now()->subDays(5));
        $this->pengumuman('Pentas Seni', terbit: now()->subDays(2));
        $this->pengumuman('Pemeriksaan Gigi', terbit: now()->subDay());
        $this->pengumuman('Lomba Mewarnai', terbit: now()->subHour());
        $this->pengumuman('Masih Draf', 'draf');
        $this->pengumuman('Terbit Besok', terbit: now()->addDay());

        foreach ([[$this->ibu, 'orang-tua.pengumuman.index'], [$this->siti, 'pengasuh.pengumuman.index']] as [$user, $rute]) {
            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSeeInOrder(['Lomba Mewarnai', 'Isi Lomba Mewarnai', 'Pemeriksaan Gigi', 'Pentas Seni'])
                ->assertDontSee('Libur Natal')
                ->assertDontSee('Masih Draf')
                ->assertDontSee('Terbit Besok')
                ->assertDontSee('Segera hadir')
                ->assertSee(route($rute), false);
        }
    }

    public function test_dashboard_pengasuh_tanpa_pengumuman_menampilkan_keadaan_kosong(): void
    {
        $this->actingAs($this->siti)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada pengumuman dari daycare.');
    }

    private function pendaftaran(string $status): int
    {
        $paketId = DB::table('paket_layanan')->insertGetId(['nama' => 'Paket Harian', 'harga' => 500000, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('pendaftaran')->insertGetId([
            'orang_tua_id' => $this->ibu->id, 'paket_layanan_id' => $paketId, 'status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_orang_tua_baru_diarahkan_mulai_pendaftaran(): void
    {
        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Selamat datang! Yuk daftarkan anak Anda')
            ->assertSee(route('orang-tua.pendaftaran.buat'), false);
    }

    public function test_orang_tua_dengan_draft_diarahkan_melanjutkan_pendaftaran(): void
    {
        $id = $this->pendaftaran('draft');

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertSee('Lanjutkan pendaftaran Anda')
            ->assertSee(route('orang-tua.pendaftaran.detail', $id), false)
            ->assertDontSee('Selamat datang! Yuk daftarkan anak Anda');
    }

    public function test_orang_tua_menunggu_verifikasi_melihat_status(): void
    {
        $id = $this->pendaftaran('menunggu_verifikasi');

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertSee('Pendaftaran sedang diperiksa Admin')
            ->assertSee(route('orang-tua.pendaftaran.detail', $id), false);
    }

    public function test_orang_tua_dengan_anak_aktif_tidak_melihat_panduan_pendaftaran(): void
    {
        $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);

        $this->actingAs($this->ibu)
            ->get(route('dashboard'))
            ->assertDontSee('Selamat datang! Yuk daftarkan anak Anda')
            ->assertDontSee('Lanjutkan pendaftaran Anda');
    }

    public function test_menu_makan_hari_ini_tampil_di_dashboard_dan_kabar_hari_ini(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        foreach ([['sarapan', 'Bubur Ayam'], ['makan_siang', 'Nasi Tim Ikan']] as [$waktu, $nama]) {
            MenuMakan::create(['tanggal' => today()->toDateString(), 'waktu_makan' => $waktu, 'nama_menu' => $nama, 'dibuat_oleh_id' => $admin->id]);
        }
        MenuMakan::create(['tanggal' => today()->addDay()->toDateString(), 'waktu_makan' => 'sarapan', 'nama_menu' => 'Menu Besok', 'dibuat_oleh_id' => $admin->id]);
        $this->buatAnak('Aisyah Putri', $this->batita, 'aktif', $this->ibu);

        foreach ([[$this->ibu, route('dashboard')], [$this->ibu, route('orang-tua.kabar-hari-ini')], [$this->siti, route('dashboard')]] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('Menu makan hari ini')
                ->assertSeeInOrder(['Sarapan', 'Bubur Ayam', 'Makan Siang', 'Nasi Tim Ikan', 'Camilan', 'Belum diisi'])
                ->assertDontSee('Menu Besok');
        }
    }

    public function test_menu_makan_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->siti)
            ->get(route('dashboard'))
            ->assertSee('Menu makan hari ini belum diisi Admin.');
    }

    public function test_akun_tanpa_peran_melihat_pesan_bukan_error(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Akun Anda belum punya peran');
    }
}
