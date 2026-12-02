<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\AnakDetail;
use App\Livewire\OrangTua\CatatanKesehatanBuat;
use App\Livewire\OrangTua\PendaftaranDetail;
use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** PBI-13a: Orang tua mengisi catatan kesehatan anak (riwayat medis, alergi, pantangan). */
class CatatanKesehatanBuatTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;

    private User $admin;

    private User $pengasuh;

    private PaketLayanan $paket;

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
    }

    /**
     * @return array{pendaftaran: Pendaftaran, anak: Anak}
     */
    private function buatAnak(
        string $nama = 'Aisyah Putri Santoso',
        string $statusPendaftaran = 'draft',
        string $statusAnak = 'menunggu',
        ?User $pemilik = null,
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
            'nama_lengkap' => $nama,
            'tanggal_lahir' => today()->subMonths(24),
            'jenis_kelamin' => 'P',
            'status' => $statusAnak,
        ]);

        return ['pendaftaran' => $pendaftaran, 'anak' => $anak];
    }

    private function buatPenjemput(Anak $anak, bool $aktif = true): PenjemputTerdaftar
    {
        return PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Budi Santoso',
            'hubungan' => 'Ayah',
            'no_hp' => '081234567890',
            'aktif' => $aktif,
        ]);
    }

    public function test_halaman_status_draft_menampilkan_tautan_isi_catatan_kesehatan_setelah_anak_diisi(): void
    {
        $draftKosong = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'draft',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $draftKosong->id])
            ->assertDontSee('Isi catatan kesehatan');

        $data = $this->buatAnak();

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $data['pendaftaran']->id])
            ->assertSee('Isi catatan kesehatan')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.buat', ['anak' => $data['anak'], 'dari' => 'pendaftaran']).'"');
    }

    public function test_halaman_detail_anak_menampilkan_tautan_isi_catatan_kesehatan_bila_belum_diisi(): void
    {
        $data = $this->buatAnak();

        Livewire::actingAs($this->orangTua)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Isi catatan kesehatan')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.buat', $data['anak']).'"');

        CatatanKesehatan::create([
            'anak_id' => $data['anak']->id,
            'alergi' => 'Alergi susu sapi',
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertDontSee('Isi catatan kesehatan');
    }

    public function test_orang_tua_dapat_membuka_halaman_isi_catatan_kesehatan(): void
    {
        $data = $this->buatAnak('Aisyah Putri Santoso');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.buat', $data['anak']))
            ->assertOk()
            ->assertSee('Isi Catatan Kesehatan')
            ->assertSee('Aisyah Putri Santoso')
            ->assertSee('Kembali ke Detail Data Anak')
            ->assertSee('Syarat kelengkapan pendaftaran.');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.buat', ['anak' => $data['anak'], 'dari' => 'pendaftaran']))
            ->assertOk()
            ->assertSee('Kembali ke Status Pendaftaran')
            ->assertSeeHtml('href="'.route('orang-tua.pendaftaran.detail', $data['pendaftaran']).'"');
    }

    public function test_orang_tua_menyimpan_catatan_kesehatan_lengkap_dari_halaman_pendaftaran(): void
    {
        $data = $this->buatAnak('Aisyah Putri Santoso');
        $anak = $data['anak'];
        $pendaftaran = $data['pendaftaran'];

        Livewire::actingAs($this->orangTua)
            ->withQueryParams(['dari' => 'pendaftaran'])
            ->test(CatatanKesehatanBuat::class, ['anak' => $anak->id])
            ->set('riwayat_medis', '  Imunisasi dasar lengkap  ')
            ->set('alergi', '  Alergi susu sapi  ')
            ->set('pantangan_makanan', '  Keju dan mentega  ')
            ->set('catatan', '  Gunakan susu formula khusus  ')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.pendaftaran.detail', $pendaftaran));

        $catatan = CatatanKesehatan::where('anak_id', $anak->id)->first();
        $this->assertNotNull($catatan);
        $this->assertSame('Imunisasi dasar lengkap', $catatan->riwayat_medis);
        $this->assertSame('Alergi susu sapi', $catatan->alergi);
        $this->assertSame('Keju dan mentega', $catatan->pantangan_makanan);
        $this->assertSame('Gunakan susu formula khusus', $catatan->catatan);

        $pendaftaran->refresh();
        $this->assertSame('draft', $pendaftaran->status);
        $this->assertTrue($pendaftaran->kelengkapan()['kesehatan']['lengkap']);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.pendaftaran.detail', $pendaftaran))
            ->assertOk()
            ->assertSee('2 dari 3 lengkap')
            ->assertDontSee('Isi catatan kesehatan');
    }

    public function test_orang_tua_menyimpan_sebagian_kolom_dan_diarahkan_ke_detail_anak(): void
    {
        $data = $this->buatAnak('Rafi Ahmad Wijaya');
        $anak = $data['anak'];

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $anak->id])
            ->set('alergi', 'Alergi telur')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.anak.detail', $anak));

        $catatan = CatatanKesehatan::where('anak_id', $anak->id)->first();
        $this->assertNotNull($catatan);
        $this->assertNull($catatan->riwayat_medis);
        $this->assertSame('Alergi telur', $catatan->alergi);
        $this->assertNull($catatan->pantangan_makanan);
        $this->assertNull($catatan->catatan);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.detail', $anak))
            ->assertOk()
            ->assertSee('Alergi telur')
            ->assertDontSee('Catatan kesehatan belum diisi.');
    }

    public function test_orang_tua_dapat_menyimpan_konfirmasi_tidak_ada_kondisi_khusus(): void
    {
        $data = $this->buatAnak('Nayla Zahra Pratama');
        $anak = $data['anak'];

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $anak->id])
            ->set('tidak_ada_kondisi_khusus', true)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.anak.detail', $anak));

        $catatan = CatatanKesehatan::where('anak_id', $anak->id)->first();
        $this->assertNotNull($catatan);
        $this->assertNull($catatan->riwayat_medis);
        $this->assertNull($catatan->alergi);
        $this->assertNull($catatan->pantangan_makanan);
        $this->assertNull($catatan->catatan);
        $this->assertTrue($data['pendaftaran']->kelengkapan()['kesehatan']['lengkap']);
    }

    public function test_mengisi_catatan_kesehatan_terakhir_otomatis_mengajukan_pendaftaran_draft(): void
    {
        $this->travelTo(now()->setTime(10, 15));
        $data = $this->buatAnak('Aisyah Putri Santoso', 'draft');
        $this->buatPenjemput($data['anak'], aktif: true);

        $this->assertSame('draft', $data['pendaftaran']->fresh()->status);

        Livewire::actingAs($this->orangTua)
            ->withQueryParams(['dari' => 'pendaftaran'])
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->set('riwayat_medis', 'Imunisasi lengkap')
            ->set('alergi', 'Kacang tanah')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.pendaftaran.detail', $data['pendaftaran']));

        $pendaftaran = $data['pendaftaran']->fresh();
        $this->assertSame('menunggu_verifikasi', $pendaftaran->status);
        $this->assertTrue($pendaftaran->diajukan_pada->equalTo(now()));
        $this->assertStringContainsString('otomatis diajukan ke Admin', (string) session('sukses'));
    }

    public function test_pendaftaran_draft_dengan_penjemput_nonaktif_tetap_draft_setelah_isi_kesehatan(): void
    {
        $data = $this->buatAnak('Dimas Aditya', 'draft');
        $this->buatPenjemput($data['anak'], aktif: false);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->set('pantangan_makanan', 'Makanan pedas')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('draft', $data['pendaftaran']->fresh()->status);
    }

    public function test_pendaftaran_disetujui_tidak_berubah_status_saat_mengisi_catatan_kesehatan(): void
    {
        $data = $this->buatAnak('Keisha Amelia', 'disetujui', 'aktif');
        $diajukanAwal = $data['pendaftaran']->diajukan_pada;

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->set('alergi', 'Debu')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.anak.detail', $data['anak']));

        $pendaftaran = $data['pendaftaran']->fresh();
        $this->assertSame('disetujui', $pendaftaran->status);
        $this->assertTrue($pendaftaran->diajukan_pada->equalTo($diajukanAwal));
        $this->assertDatabaseHas('catatan_kesehatan', [
            'anak_id' => $data['anak']->id,
            'alergi' => 'Debu',
        ]);
    }

    public function test_semua_kolom_kosong_atau_hanya_spasi_tanpa_konfirmasi_ditolak_dengan_pesan_bahasa_indonesia(): void
    {
        $data = $this->buatAnak();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->call('simpan')
            ->assertHasErrors(['tidak_ada_kondisi_khusus' => 'accepted'])
            ->assertSee('Isi minimal satu informasi kesehatan anak, atau centang konfirmasi jika anak tidak memiliki kondisi khusus.');

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->set('riwayat_medis', '   ')
            ->set('alergi', '   ')
            ->set('pantangan_makanan', '   ')
            ->set('catatan', '   ')
            ->call('simpan')
            ->assertHasErrors(['tidak_ada_kondisi_khusus' => 'accepted']);

        $this->assertDatabaseCount('catatan_kesehatan', 0);
    }

    public function test_kolom_melebihi_batas_karakter_ditolak_dengan_pesan_bahasa_indonesia(): void
    {
        $data = $this->buatAnak();
        $terlaluPanjang = str_repeat('a', CatatanKesehatan::MAKS_KARAKTER + 1);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->set('riwayat_medis', $terlaluPanjang)
            ->set('alergi', $terlaluPanjang)
            ->set('pantangan_makanan', $terlaluPanjang)
            ->set('catatan', $terlaluPanjang)
            ->call('simpan')
            ->assertHasErrors([
                'riwayat_medis' => 'max',
                'alergi' => 'max',
                'pantangan_makanan' => 'max',
                'catatan' => 'max',
            ])
            ->assertSee('Riwayat medis maksimal 1.000 karakter.')
            ->assertSee('Informasi alergi maksimal 1.000 karakter.')
            ->assertSee('Pantangan makanan maksimal 1.000 karakter.')
            ->assertSee('Catatan lain maksimal 1.000 karakter.');

        $this->assertDatabaseCount('catatan_kesehatan', 0);
    }

    public function test_anak_yang_sudah_punya_catatan_kesehatan_diarahkan_kembali(): void
    {
        $data = $this->buatAnak();
        CatatanKesehatan::create([
            'anak_id' => $data['anak']->id,
            'riwayat_medis' => 'Imunisasi lengkap',
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.buat', $data['anak']))
            ->assertRedirect(route('orang-tua.anak.detail', $data['anak']));

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.buat', ['anak' => $data['anak'], 'dari' => 'pendaftaran']))
            ->assertRedirect(route('orang-tua.pendaftaran.detail', $data['pendaftaran']));
    }

    public function test_tidak_bisa_menyimpan_dua_catatan_kesehatan_untuk_anak_yang_sama(): void
    {
        $data = $this->buatAnak();

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id]);

        // Disimpan lebih dulu dari tab lain.
        CatatanKesehatan::create([
            'anak_id' => $data['anak']->id,
            'alergi' => 'Alergi pertama',
        ]);

        $halaman->set('alergi', 'Alergi kedua')
            ->call('simpan')
            ->assertHasErrors('riwayat_medis')
            ->assertSee('Catatan kesehatan untuk anak ini sudah diisi sebelumnya.')
            ->assertNoRedirect();

        $this->assertDatabaseCount('catatan_kesehatan', 1);
        $this->assertSame('Alergi pertama', CatatanKesehatan::where('anak_id', $data['anak']->id)->value('alergi'));
    }

    public function test_anak_dihapus_saat_form_terbuka_kembali_ke_daftar_anak_dengan_pesan_galat(): void
    {
        $data = $this->buatAnak();

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id]);

        $data['pendaftaran']->hapusDraft();

        $halaman->set('alergi', 'Alergi susu sapi')
            ->call('simpan')
            ->assertRedirect(route('orang-tua.anak.index'));

        $this->assertSame('Data anak ini sudah tidak tersedia, catatan kesehatan tidak disimpan.', session('galat'));
        $this->assertDatabaseCount('catatan_kesehatan', 0);
    }

    public function test_orang_tua_tidak_dapat_mengisi_catatan_kesehatan_anak_orang_lain_dan_mendapat_404(): void
    {
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');
        $milikLain = $this->buatAnak('Anak Orang Lain', 'draft', 'menunggu', $orangTuaLain);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.buat', $milikLain['anak']))
            ->assertNotFound();
    }

    public function test_anak_yang_sudah_dihapus_mengembalikan_404(): void
    {
        $data = $this->buatAnak();
        $data['pendaftaran']->hapusDraft();

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.buat', $data['anak']))
            ->assertNotFound();
    }

    public function test_role_lain_dan_tamu_tidak_dapat_mengakses_halaman_isi_catatan_kesehatan(): void
    {
        $data = $this->buatAnak();

        $this->get(route('orang-tua.catatan-kesehatan.buat', $data['anak']))
            ->assertRedirect(route('login'));

        $this->actingAs($this->admin)
            ->get(route('orang-tua.catatan-kesehatan.buat', $data['anak']))
            ->assertForbidden();

        $this->actingAs($this->pengasuh)
            ->get(route('orang-tua.catatan-kesehatan.buat', $data['anak']))
            ->assertForbidden();
    }

    public function test_pengguna_tanpa_permission_ditolak_di_komponen_livewire(): void
    {
        $data = $this->buatAnak();

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->set('alergi', 'Alergi kacang');

        $this->orangTua->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $halaman->call('simpan')
            ->assertForbidden();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanBuat::class, ['anak' => $data['anak']->id])
            ->assertForbidden();

        $this->assertDatabaseCount('catatan_kesehatan', 0);
    }
}
