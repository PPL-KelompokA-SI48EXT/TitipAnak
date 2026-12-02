<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\AnakDetail;
use App\Livewire\OrangTua\CatatanKesehatanBuat;
use App\Livewire\OrangTua\CatatanKesehatanDetail;
use App\Livewire\OrangTua\CatatanKesehatanIndex;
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

/** PBI-13b: Orang tua melihat catatan kesehatan anak miliknya sendiri (daftar dan rincian). */
class CatatanKesehatanLihatTest extends TestCase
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

    public function test_menu_sidebar_catatan_kesehatan_tampil_hanya_untuk_orang_tua(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Catatan Kesehatan')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.index').'"');

        foreach ([$this->admin, $this->pengasuh] as $penggunaLain) {
            $this->actingAs($penggunaLain)
                ->get(route('dashboard'))
                ->assertDontSeeHtml('href="'.route('orang-tua.catatan-kesehatan.index').'"');
        }
    }

    public function test_orang_tua_melihat_daftar_catatan_kesehatan_anak_beserta_urutan_dan_statusnya(): void
    {
        $nonaktif = $this->buatAnak('Candra Wijaya', 'nonaktif', 'ditolak', null, null, ['jenis_kelamin' => 'L']);
        $menunggu = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft', null, null, ['jenis_kelamin' => 'L']);
        $aktif = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok, null, ['jenis_kelamin' => 'P']);

        CatatanKesehatan::create([
            'anak_id' => $aktif['anak']->id,
            'riwayat_medis' => 'Imunisasi dasar lengkap',
            'alergi' => 'Alergi susu sapi',
            'pantangan_makanan' => 'Keju dan mentega',
            'catatan' => 'Gunakan susu formula khusus',
        ]);

        CatatanKesehatan::create([
            'anak_id' => $nonaktif['anak']->id,
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.index'))
            ->assertOk()
            ->assertSee('Catatan Kesehatan')
            ->assertSeeInOrder(['Aisyah Putri Santoso', 'Naufal Hakim Santoso', 'Candra Wijaya'])
            ->assertSee('Ada 1 anak yang belum memiliki catatan kesehatan.')
            ->assertSee('Sudah diisi')
            ->assertSee('Belum diisi')
            ->assertSee('Imunisasi dasar lengkap')
            ->assertSee('Alergi susu sapi')
            ->assertSee('Keju dan mentega')
            ->assertSee('Gunakan susu formula khusus')
            ->assertSee('Catatan kesehatan belum diisi.')
            ->assertSee('Tidak ada riwayat medis, alergi, maupun pantangan makanan khusus.')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.detail', $aktif['anak']).'"')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.detail', $nonaktif['anak']).'"')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.buat', ['anak' => $menunggu['anak'], 'dari' => 'catatan-kesehatan']).'"');
    }

    public function test_banner_belum_diisi_hilang_bila_seluruh_anak_sudah_memiliki_catatan_kesehatan(): void
    {
        $data = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok);
        CatatanKesehatan::create([
            'anak_id' => $data['anak']->id,
            'alergi' => 'Alergi debu',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->assertSee('Alergi debu')
            ->assertDontSee('belum memiliki catatan kesehatan.');
    }

    public function test_daftar_hanya_menampilkan_catatan_kesehatan_anak_milik_sendiri(): void
    {
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');
        $milikSendiri = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok);
        $milikLain = $this->buatAnak('Rafi Milik Orang Lain', 'aktif', 'disetujui', $this->kelompok, $orangTuaLain);

        CatatanKesehatan::create([
            'anak_id' => $milikSendiri['anak']->id,
            'alergi' => 'Alergi susu sapi',
        ]);
        CatatanKesehatan::create([
            'anak_id' => $milikLain['anak']->id,
            'alergi' => 'Alergi rahasia milik orang lain',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->assertSee('Aisyah Putri Santoso')
            ->assertSee('Alergi susu sapi')
            ->assertDontSee('Rafi Milik Orang Lain')
            ->assertDontSee('Alergi rahasia milik orang lain');
    }

    public function test_daftar_kosong_menampilkan_pesan_dan_tautan_buat_pendaftaran(): void
    {
        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.index'))
            ->assertOk()
            ->assertSee('Belum ada data anak.')
            ->assertSeeHtml('href="'.route('orang-tua.pendaftaran.buat').'"');
    }

    public function test_anak_yang_dihapus_tidak_muncul_di_daftar_dan_detail_mengembalikan_404(): void
    {
        $data = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft');
        CatatanKesehatan::create([
            'anak_id' => $data['anak']->id,
            'alergi' => 'Alergi telur',
        ]);
        $data['pendaftaran']->hapusDraft();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->assertDontSee('Naufal Hakim Santoso')
            ->assertDontSee('Alergi telur')
            ->assertSee('Belum ada data anak.');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.detail', $data['anak']))
            ->assertNotFound();
    }

    public function test_orang_tua_dapat_melihat_rincian_catatan_kesehatan_lengkap_anak_miliknya(): void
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

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.detail', $anak))
            ->assertOk()
            ->assertSee('Catatan Kesehatan')
            ->assertSee('Aisyah Putri Santoso')
            ->assertSee('Perempuan')
            ->assertSee('1 tahun 8 bulan')
            ->assertSee('Batita')
            ->assertSee('12–23 bulan')
            ->assertSee('Catatan kesehatan tersimpan.')
            ->assertSee('Sudah diisi')
            ->assertSee('Imunisasi dasar lengkap')
            ->assertSee('Alergi susu sapi')
            ->assertSee('Keju dan mentega')
            ->assertSee('Gunakan susu formula khusus')
            ->assertSee('Perlu diperhatikan')
            ->assertSee('Kembali ke Catatan Kesehatan')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.index').'"')
            ->assertSeeHtml('href="'.route('orang-tua.anak.detail', $anak).'"')
            ->assertSeeHtml('href="'.route('orang-tua.pendaftaran.detail', $data['pendaftaran']).'"');
    }

    public function test_rincian_catatan_kesehatan_sebagian_terisi_menampilkan_penanda_kolom_kosong(): void
    {
        $data = $this->buatAnak('Rafi Ahmad Wijaya', 'aktif', 'disetujui', $this->kelompok, null, [
            'jenis_kelamin' => 'L',
        ]);

        CatatanKesehatan::create([
            'anak_id' => $data['anak']->id,
            'alergi' => 'Alergi kacang tanah',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Catatan kesehatan tersimpan.')
            ->assertSee('Alergi kacang tanah')
            ->assertSee('Tidak ada riwayat medis khusus.')
            ->assertSee('Tidak ada pantangan makanan tercatat.')
            ->assertSee('Tidak ada catatan tambahan.');
    }

    public function test_rincian_tanpa_kondisi_khusus_menampilkan_konfirmasi_di_detail_kesehatan_dan_detail_anak(): void
    {
        $data = $this->buatAnak('Nayla Zahra Pratama', 'aktif', 'disetujui', $this->kelompok);
        $catatan = CatatanKesehatan::create(['anak_id' => $data['anak']->id]);

        $this->assertTrue($catatan->tanpaKondisiKhusus());
        $this->assertFalse($catatan->memilikiKondisiKhusus());

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Tidak ada kondisi khusus.')
            ->assertSee('Sudah diisi')
            ->assertDontSee('Catatan kesehatan belum diisi.');

        Livewire::actingAs($this->orangTua)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Tidak ada riwayat medis, alergi, maupun pantangan makanan khusus.')
            ->assertSee('Lihat catatan kesehatan')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.detail', ['anak' => $data['anak'], 'dari' => 'anak']).'"');
    }

    public function test_rincian_catatan_kesehatan_yang_belum_diisi_menampilkan_ajakan_mengisi(): void
    {
        $data = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft');

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Belum diisi.')
            ->assertSee('syarat kelengkapan pendaftaran Draft.')
            ->assertSee('Catatan kesehatan belum diisi.')
            ->assertSee('Isi catatan kesehatan')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.buat', ['anak' => $data['anak'], 'dari' => 'catatan-kesehatan-detail']).'"');
    }

    public function test_tautan_kembali_mengikuti_konteks_halaman_asal(): void
    {
        $data = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok);
        CatatanKesehatan::create(['anak_id' => $data['anak']->id, 'alergi' => 'Alergi telur']);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.detail', ['anak' => $data['anak'], 'dari' => 'anak']))
            ->assertOk()
            ->assertSee('Kembali ke Detail Data Anak')
            ->assertSeeHtml('href="'.route('orang-tua.anak.detail', $data['anak']).'"');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.detail', ['anak' => $data['anak'], 'dari' => 'pendaftaran']))
            ->assertOk()
            ->assertSee('Kembali ke Status Pendaftaran')
            ->assertSeeHtml('href="'.route('orang-tua.pendaftaran.detail', $data['pendaftaran']).'"');
    }

    public function test_halaman_status_pendaftaran_menampilkan_tautan_lihat_catatan_kesehatan_bila_sudah_diisi(): void
    {
        $data = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft');

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $data['pendaftaran']->id])
            ->assertDontSee('Lihat catatan kesehatan');

        CatatanKesehatan::create([
            'anak_id' => $data['anak']->id,
            'riwayat_medis' => 'Imunisasi lengkap',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $data['pendaftaran']->id])
            ->assertSee('Lihat catatan kesehatan')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.detail', ['anak' => $data['anak'], 'dari' => 'pendaftaran']).'"');
    }

    public function test_mengisi_catatan_kesehatan_dari_halaman_catatan_kesehatan_kembali_dan_tetap_memicu_observer(): void
    {
        $data = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft');
        PenjemputTerdaftar::create([
            'anak_id' => $data['anak']->id,
            'nama_lengkap' => 'Budi Santoso',
            'hubungan' => 'Ayah',
            'no_hp' => '081234567890',
            'aktif' => true,
        ]);

        Livewire::actingAs($this->orangTua)
            ->withQueryParams(['dari' => 'catatan-kesehatan-detail'])
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->assertSee('Kembali ke Catatan Kesehatan')
            ->set('alergi', 'Alergi susu sapi')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.catatan-kesehatan.detail', $data['anak']));

        $this->assertSame('menunggu_verifikasi', $data['pendaftaran']->fresh()->status);

        $anakLain = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->kelompok);

        Livewire::actingAs($this->orangTua)
            ->withQueryParams(['dari' => 'catatan-kesehatan'])
            ->test(CatatanKesehatanBuat::class, ['anak' => $anakLain['anak']->id])
            ->assertSee('Kembali ke Catatan Kesehatan')
            ->set('riwayat_medis', 'Imunisasi lengkap')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.catatan-kesehatan.index'));
    }

    public function test_anak_dihapus_saat_halaman_rincian_terbuka_kembali_ke_daftar_dengan_pesan_galat(): void
    {
        $data = $this->buatAnak('Naufal Hakim Santoso', 'menunggu', 'draft');
        CatatanKesehatan::create(['anak_id' => $data['anak']->id, 'alergi' => 'Debu']);

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id]);

        $data['pendaftaran']->hapusDraft();

        $halaman->call('$refresh')
            ->assertRedirect(route('orang-tua.catatan-kesehatan.index'));

        $this->assertSame('Data anak sudah tidak tersedia.', session('galat'));
    }

    public function test_orang_tua_tidak_dapat_melihat_catatan_kesehatan_anak_milik_orang_lain_dan_mendapat_404(): void
    {
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');
        $milikLain = $this->buatAnak('Anak Orang Lain', 'aktif', 'disetujui', $this->kelompok, $orangTuaLain);
        CatatanKesehatan::create([
            'anak_id' => $milikLain['anak']->id,
            'alergi' => 'Alergi rahasia',
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.detail', $milikLain['anak']))
            ->assertNotFound();
    }

    public function test_role_lain_dan_tamu_tidak_dapat_mengakses_halaman_catatan_kesehatan_orang_tua(): void
    {
        $data = $this->buatAnak();

        $this->get(route('orang-tua.catatan-kesehatan.index'))
            ->assertRedirect(route('login'));

        $this->get(route('orang-tua.catatan-kesehatan.detail', $data['anak']))
            ->assertRedirect(route('login'));

        foreach ([$this->admin, $this->pengasuh] as $penggunaLain) {
            $this->actingAs($penggunaLain)
                ->get(route('orang-tua.catatan-kesehatan.index'))
                ->assertForbidden();

            $this->actingAs($penggunaLain)
                ->get(route('orang-tua.catatan-kesehatan.detail', $data['anak']))
                ->assertForbidden();
        }
    }

    public function test_pengguna_tanpa_permission_ditolak_di_komponen_livewire(): void
    {
        $data = $this->buatAnak();

        $this->orangTua->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->assertForbidden();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->assertForbidden();
    }
}
