<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\AnakDetail;
use App\Livewire\OrangTua\AnakIndex;
use App\Livewire\OrangTua\PendaftaranDetail;
use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** PBI-12b: Orang tua melihat data anak miliknya sendiri (daftar dan detail). */
class AnakLihatTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;

    private User $admin;

    private User $pengasuh;

    private PaketLayanan $paket;

    private KelompokUsia $kelompok;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->admin = User::factory()->create()->assignRole('admin');
        $this->pengasuh = User::factory()->create()->assignRole('pengasuh');
        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day', 'deskripsi' => 'Senin sampai Jumat.', 'harga' => 2500000, 'aktif' => true,
        ]);
        $this->kelompok = KelompokUsia::create([
            'nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atributAnak
     * @return array{pendaftaran: Pendaftaran, anak: Anak}
     */
    private function buatAnak(
        string $nama = 'Aisyah Putri Santoso',
        string $statusAnak = 'aktif',
        string $statusPendaftaran = 'disetujui',
        ?KelompokUsia $kelompok = null,
        ?User $pemilik = null,
        array $atributAnak = [],
    ): array {
        $ortu = $pemilik ?? $this->orangTua;

        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $ortu->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => $statusPendaftaran,
            'diajukan_pada' => $statusPendaftaran === 'draft' ? null : now()->subDays(2),
            'diverifikasi_oleh_id' => in_array($statusPendaftaran, ['disetujui', 'ditolak'], true) ? $this->admin->id : null,
            'diverifikasi_pada' => in_array($statusPendaftaran, ['disetujui', 'ditolak'], true) ? now()->subDay() : null,
        ]);

        $anak = Anak::create([
            'pendaftaran_id' => $pendaftaran->id,
            'orang_tua_id' => $ortu->id,
            'kelompok_usia_id' => $kelompok?->id,
            'nama_lengkap' => $nama,
            'tanggal_lahir' => today()->subMonths(18),
            'jenis_kelamin' => 'P',
            'status' => $statusAnak,
            ...$atributAnak,
        ]);

        return ['pendaftaran' => $pendaftaran, 'anak' => $anak];
    }

    public function test_menu_sidebar_data_anak_aktif_mengarah_ke_daftar_anak_untuk_orang_tua(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Anak')
            ->assertSeeHtml('href="'.route('orang-tua.anak.index').'"');

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertDontSeeHtml('href="'.route('orang-tua.anak.index').'"');

        $this->actingAs($this->pengasuh)
            ->get(route('dashboard'))
            ->assertDontSeeHtml('href="'.route('orang-tua.anak.index').'"');
    }

    public function test_orang_tua_melihat_daftar_anak_miliknya_beserta_ringkasan_dan_urutannya(): void
    {
        $nonaktif = $this->buatAnak('Candra Wijaya', 'nonaktif', 'ditolak', null, null, ['jenis_kelamin' => 'L']);
        $menunggu = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft', null, null, ['jenis_kelamin' => 'L']);
        $aktif = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok, null, ['jenis_kelamin' => 'P']);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.index'))
            ->assertOk()
            ->assertSee('Data Anak')
            ->assertSeeInOrder(['Aisyah Putri Santoso', 'Naufal Hakim Santoso', 'Candra Wijaya'])
            ->assertSee('Batita')
            ->assertSee('Belum ditetapkan')
            ->assertSee('Perempuan')
            ->assertSee('Laki-laki')
            ->assertSee('Full Day')
            ->assertSeeHtml('href="'.route('orang-tua.anak.detail', $aktif['anak']).'"')
            ->assertSeeHtml('href="'.route('orang-tua.anak.detail', $menunggu['anak']).'"')
            ->assertSeeHtml('href="'.route('orang-tua.anak.detail', $nonaktif['anak']).'"');
    }

    public function test_daftar_hanya_menampilkan_anak_milik_sendiri(): void
    {
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');
        $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok);
        $this->buatAnak('Rafi Milik Orang Lain', 'aktif', 'disetujui', $this->kelompok, $orangTuaLain);

        Livewire::actingAs($this->orangTua)
            ->test(AnakIndex::class)
            ->assertSee('Aisyah Putri Santoso')
            ->assertDontSee('Rafi Milik Orang Lain');
    }

    public function test_daftar_kosong_menampilkan_pesan_dan_tautan_buat_pendaftaran(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.index'))
            ->assertOk()
            ->assertSee('Belum ada data anak.')
            ->assertSeeHtml('href="'.route('orang-tua.pendaftaran.buat').'"');
    }

    public function test_banner_pendaftaran_draft_tanpa_anak_menampilkan_tautan_tambah_data_anak(): void
    {
        $draft = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'draft',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(AnakIndex::class)
            ->assertSee('Ada 1 pendaftaran Draft yang belum memiliki data anak.')
            ->assertSee('Tambah data anak')
            ->assertSeeHtml('href="'.route('orang-tua.anak.buat', $draft).'"');
    }

    public function test_anak_yang_dihapus_tidak_muncul_di_daftar_dan_detail_mengembalikan_404(): void
    {
        $data = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft');
        $data['pendaftaran']->hapusDraft();

        Livewire::actingAs($this->orangTua)
            ->test(AnakIndex::class)
            ->assertDontSee('Naufal Hakim Santoso')
            ->assertSee('Belum ada data anak.');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.detail', $data['anak']))
            ->assertNotFound();
    }

    public function test_orang_tua_dapat_melihat_detail_anak_aktif_beserta_kesehatan_dan_penjemput(): void
    {
        $data = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok, null, [
            'tanggal_lahir' => today()->subMonths(20),
            'jenis_kelamin' => 'P',
        ]);
        $anak = $data['anak'];

        CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Imunisasi dasar lengkap',
            'alergi' => 'Alergi susu sapi',
            'pantangan_makanan' => 'Keju dan mentega',
            'catatan' => 'Gunakan susu formula khusus',
        ]);

        PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Budi Santoso',
            'hubungan' => 'Ayah',
            'no_hp' => '081234567890',
            'aktif' => true,
        ]);

        PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Penjemput Nonaktif',
            'hubungan' => 'Paman',
            'no_hp' => '081299999999',
            'aktif' => false,
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.detail', $anak))
            ->assertOk()
            ->assertSee('Aisyah Putri Santoso')
            ->assertSee('Perempuan')
            ->assertSee('1 tahun 8 bulan')
            ->assertSee('Batita')
            ->assertSee('12–23 bulan')
            ->assertSee('Aktif.')
            ->assertSee('Full Day')
            ->assertSee('Imunisasi dasar lengkap')
            ->assertSee('Alergi susu sapi')
            ->assertSee('Keju dan mentega')
            ->assertSee('Gunakan susu formula khusus')
            ->assertSee('Budi Santoso')
            ->assertSee('Ayah')
            ->assertSee('081234567890')
            ->assertSee('1 orang')
            ->assertDontSee('Penjemput Nonaktif')
            ->assertSeeHtml('href="'.route('orang-tua.anak.index').'"')
            ->assertSeeHtml('href="'.route('orang-tua.pendaftaran.detail', $data['pendaftaran']).'"')
            ->assertSeeHtml('href="'.route('orang-tua.penjemput.index').'"');
    }

    public function test_detail_anak_menunggu_tanpa_kesehatan_dan_penjemput_menampilkan_status_kosong(): void
    {
        $data = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft', null, null, [
            'tanggal_lahir' => today()->subMonths(8),
            'jenis_kelamin' => 'L',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Naufal Hakim Santoso')
            ->assertSee('Laki-laki')
            ->assertSee('8 bulan')
            ->assertSee('Menunggu.')
            ->assertSee('Belum ditetapkan')
            ->assertSee('Catatan kesehatan belum diisi.')
            ->assertSee('Belum ada penjemput terdaftar.')
            ->assertSee('0 orang');
    }

    public function test_detail_anak_nonaktif_menampilkan_alert_nonaktif(): void
    {
        $data = $this->buatAnak('Bima Satria', 'nonaktif', 'ditolak');

        Livewire::actingAs($this->orangTua)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Nonaktif.')
            ->assertSee('Data anak saat ini berstatus nonaktif.');
    }

    public function test_orang_tua_tidak_dapat_melihat_detail_anak_milik_orang_lain(): void
    {
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');
        $milikLain = $this->buatAnak('Anak Orang Lain', 'aktif', 'disetujui', $this->kelompok, $orangTuaLain);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.detail', $milikLain['anak']))
            ->assertNotFound();
    }

    public function test_role_lain_dan_tamu_tidak_dapat_mengakses_halaman_data_anak(): void
    {
        $data = $this->buatAnak();

        $this->get(route('orang-tua.anak.index'))
            ->assertRedirect(route('login'));

        $this->get(route('orang-tua.anak.detail', $data['anak']))
            ->assertRedirect(route('login'));

        foreach ([$this->admin, $this->pengasuh] as $penggunaLain) {
            $this->actingAs($penggunaLain)
                ->get(route('orang-tua.anak.index'))
                ->assertForbidden();

            $this->actingAs($penggunaLain)
                ->get(route('orang-tua.anak.detail', $data['anak']))
                ->assertForbidden();
        }
    }

    public function test_pengguna_tanpa_permission_ditolak_di_komponen_livewire(): void
    {
        $data = $this->buatAnak();

        $this->orangTua->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::actingAs($this->orangTua)
            ->test(AnakIndex::class)
            ->assertForbidden();

        Livewire::actingAs($this->orangTua)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertForbidden();
    }

    public function test_halaman_status_pendaftaran_menampilkan_tautan_detail_anak_bila_sudah_diisi(): void
    {
        $draftKosong = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'draft',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $draftKosong->id])
            ->assertDontSee('Lihat detail anak');

        $data = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $data['pendaftaran']->id])
            ->assertSee('Lihat detail anak')
            ->assertSeeHtml('href="'.route('orang-tua.anak.detail', $data['anak']).'"');
    }
}
