<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AnakDetail;
use App\Livewire\Admin\AnakIndex;
use App\Livewire\Admin\PendaftaranDetail;
use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** PBI-12c: Admin melihat daftar seluruh anak beserta rinciannya. */
class AnakIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengasuh;

    private User $orangTua;

    private PaketLayanan $paket;

    private KelompokUsia $batita;

    private KelompokUsia $toddler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['nama' => 'Admin Daycare'])->assignRole('admin');
        $this->pengasuh = User::factory()->create(['nama' => 'Pengasuh Uji'])->assignRole('pengasuh');
        $this->orangTua = User::factory()->create(['nama' => 'Budi Santoso', 'email' => 'budi@contoh.test'])->assignRole('orang_tua');

        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day', 'deskripsi' => 'Senin sampai Jumat.', 'harga' => 2500000, 'aktif' => true,
        ]);
        $this->batita = KelompokUsia::create([
            'nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12,
        ]);
        $this->toddler = KelompokUsia::create([
            'nama' => 'Toddler', 'usia_min_bulan' => 24, 'usia_maks_bulan' => 35, 'kapasitas' => 15,
        ]);
    }

    /**
     * Membuat pendaftaran beserta anak tanpa memicu observer kelengkapan.
     *
     * @param  array<string, mixed>  $atributAnak
     * @return array{pendaftaran: Pendaftaran, anak: Anak, orangTua: User}
     */
    private function buatAnak(
        string $namaAnak = 'Aisyah Putri Santoso',
        string $statusAnak = 'aktif',
        string $statusPendaftaran = 'disetujui',
        ?KelompokUsia $kelompok = null,
        ?User $orangTua = null,
        array $atributAnak = [],
    ): array {
        $ortu = $orangTua ?? User::factory()->create()->assignRole('orang_tua');

        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $ortu->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => $statusPendaftaran,
            'diajukan_pada' => $statusPendaftaran === 'draft' ? null : now()->subDays(2),
            'diverifikasi_oleh_id' => in_array($statusPendaftaran, ['disetujui', 'ditolak'], true) ? $this->admin->id : null,
            'diverifikasi_pada' => in_array($statusPendaftaran, ['disetujui', 'ditolak'], true) ? now()->subDay() : null,
        ]);

        $anak = Anak::withoutEvents(fn () => Anak::create([
            'pendaftaran_id' => $pendaftaran->id,
            'orang_tua_id' => $ortu->id,
            'kelompok_usia_id' => $kelompok?->id,
            'nama_lengkap' => $namaAnak,
            'tanggal_lahir' => today()->subMonths(18),
            'jenis_kelamin' => 'P',
            'status' => $statusAnak,
            ...$atributAnak,
        ]));

        return ['pendaftaran' => $pendaftaran, 'anak' => $anak, 'orangTua' => $ortu];
    }

    public function test_menu_sidebar_data_anak_admin_hanya_tampil_untuk_admin(): void
    {
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Anak')
            ->assertSeeHtml('href="'.route('admin.anak.index').'"');

        foreach ([$this->orangTua, $this->pengasuh] as $penggunaLain) {
            $this->actingAs($penggunaLain)
                ->get(route('dashboard'))
                ->assertDontSeeHtml('href="'.route('admin.anak.index').'"');
        }
    }

    public function test_admin_melihat_daftar_seluruh_anak_dari_berbagai_orang_tua_dan_urutannya(): void
    {
        $ortuLain = User::factory()->create(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.test'])->assignRole('orang_tua');

        $nonaktif = $this->buatAnak('Candra Wijaya', 'nonaktif', 'ditolak', null, $ortuLain, ['jenis_kelamin' => 'L']);
        $menunggu = $this->buatAnak('Zidan Alfarizi', 'menunggu', 'menunggu_verifikasi', null, $this->orangTua, ['jenis_kelamin' => 'L']);
        $aktifB = $this->buatAnak('Rafi Ahmad', 'aktif', 'disetujui', $this->toddler, $ortuLain, ['jenis_kelamin' => 'L']);
        $aktifA = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->batita, $this->orangTua, ['jenis_kelamin' => 'P']);

        $this->actingAs($this->admin)
            ->get(route('admin.anak.index'))
            ->assertOk()
            ->assertSee('Data Anak')
            ->assertSee('2 anak aktif')
            ->assertSeeInOrder(['Aisyah Putri Santoso', 'Rafi Ahmad', 'Zidan Alfarizi', 'Candra Wijaya'])
            ->assertSee('Budi Santoso')
            ->assertSee('budi@contoh.test')
            ->assertSee('Siti Aminah')
            ->assertSee('siti@contoh.test')
            ->assertSee('Batita')
            ->assertSee('Toddler')
            ->assertSee('Belum ditetapkan')
            ->assertSee('Full Day')
            ->assertSeeHtml('href="'.route('admin.anak.detail', $aktifA['anak']).'"')
            ->assertSeeHtml('href="'.route('admin.anak.detail', $aktifB['anak']).'"')
            ->assertSeeHtml('href="'.route('admin.anak.detail', $menunggu['anak']).'"')
            ->assertSeeHtml('href="'.route('admin.anak.detail', $nonaktif['anak']).'"');
    }

    public function test_filter_status_anak(): void
    {
        $this->buatAnak('Aisyah Aktif', 'aktif', 'disetujui', $this->batita);
        $this->buatAnak('Zidan Menunggu', 'menunggu', 'menunggu_verifikasi');
        $this->buatAnak('Candra Nonaktif', 'nonaktif', 'ditolak');

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->call('pilihStatus', 'aktif')
            ->assertSet('status', 'aktif')
            ->assertSee('Aisyah Aktif')
            ->assertDontSee('Zidan Menunggu')
            ->assertDontSee('Candra Nonaktif')
            ->call('pilihStatus', 'menunggu')
            ->assertSet('status', 'menunggu')
            ->assertSee('Zidan Menunggu')
            ->assertDontSee('Aisyah Aktif')
            ->call('pilihStatus', 'nonaktif')
            ->assertSet('status', 'nonaktif')
            ->assertSee('Candra Nonaktif')
            ->assertDontSee('Zidan Menunggu')
            ->call('pilihStatus', 'tidak-dikenal')
            ->assertSet('status', '')
            ->assertSee('Aisyah Aktif')
            ->assertSee('Zidan Menunggu')
            ->assertSee('Candra Nonaktif');
    }

    public function test_filter_kelompok_usia_termasuk_belum_ditetapkan(): void
    {
        $this->buatAnak('Aisyah Batita', 'aktif', 'disetujui', $this->batita);
        $this->buatAnak('Rafi Toddler', 'aktif', 'disetujui', $this->toddler);
        $this->buatAnak('Zidan Belum', 'menunggu', 'menunggu_verifikasi', null);

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->set('kelompok', (string) $this->batita->id)
            ->assertSee('Aisyah Batita')
            ->assertDontSee('Rafi Toddler')
            ->assertDontSee('Zidan Belum')
            ->set('kelompok', 'belum')
            ->assertSee('Zidan Belum')
            ->assertDontSee('Aisyah Batita')
            ->assertDontSee('Rafi Toddler')
            ->set('kelompok', '99999')
            ->assertSee('Aisyah Batita')
            ->assertSee('Rafi Toddler')
            ->assertSee('Zidan Belum');
    }

    public function test_pencarian_nama_anak_atau_orang_tua_dan_reset_filter(): void
    {
        $ortuLain = User::factory()->create(['nama' => 'Siti Aminah'])->assignRole('orang_tua');
        $this->buatAnak('Aisyah Putri', 'aktif', 'disetujui', $this->batita, $this->orangTua);
        $this->buatAnak('Rafi Ahmad', 'aktif', 'disetujui', $this->toddler, $ortuLain);

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->set('q', 'aisyah')
            ->assertSee('Aisyah Putri')
            ->assertDontSee('Rafi Ahmad')
            ->set('q', 'Siti')
            ->assertSee('Rafi Ahmad')
            ->assertDontSee('Aisyah Putri')
            ->set('q', 'Tidak Ada Nama Ini')
            ->assertSee('Tidak ada hasil')
            ->assertSee('Reset filter')
            ->call('resetFilter')
            ->assertSet('status', '')
            ->assertSet('kelompok', '')
            ->assertSet('q', '')
            ->assertSee('Aisyah Putri')
            ->assertSee('Rafi Ahmad');
    }

    public function test_daftar_anak_dipaginasi_dan_filter_kembali_ke_halaman_pertama(): void
    {
        foreach (range(1, 13) as $nomor) {
            $this->buatAnak(sprintf('Anak Nomor %02d', $nomor));
        }

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertSee('Anak Nomor 12')
            ->assertDontSee('Anak Nomor 13')
            ->call('nextPage')
            ->assertSee('Anak Nomor 13')
            ->assertDontSee('Anak Nomor 12')
            ->set('q', 'Nomor 01')
            ->assertSee('Anak Nomor 01')
            ->call('resetFilter')
            ->call('nextPage')
            ->call('pilihStatus', 'aktif')
            ->assertSee('Anak Nomor 01');
    }

    public function test_menghapus_anak_terakhir_di_halaman_kembali_ke_halaman_sebelumnya(): void
    {
        foreach (range(1, 12) as $nomor) {
            $this->buatAnak(sprintf('Anak Nomor %02d', $nomor));
        }
        $terakhir = $this->buatAnak('Zaki Draft', 'menunggu', 'draft')['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->call('nextPage')
            ->call('konfirmasiHapus', $terakhir->id)
            ->call('hapus')
            ->assertSee('Anak Nomor 12')
            ->assertDontSee('Tidak ada hasil');
    }

    public function test_keadaan_kosong_saat_belum_ada_data_anak(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertSee('Belum ada data anak')
            ->assertSee('0 anak aktif');
    }

    public function test_anak_yang_dihapus_tidak_tampil_di_daftar_dan_detail_mengembalikan_404(): void
    {
        $data = $this->buatAnak('Naufal Draft', 'menunggu', 'draft', null, $this->orangTua);
        $data['pendaftaran']->hapusDraft();

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertDontSee('Naufal Draft')
            ->assertSee('Belum ada data anak');

        $this->actingAs($this->admin)
            ->get(route('admin.anak.detail', $data['anak']))
            ->assertNotFound();
    }

    public function test_admin_dapat_melihat_detail_anak_beserta_orang_tua_pendaftaran_kesehatan_dan_penjemput(): void
    {
        DB::table('profil_orang_tua')->insert([
            'pengguna_id' => $this->orangTua->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 10 Bandung',
            'pekerjaan' => 'Pegawai Swasta',
            'kontak_darurat' => '081299990000 (Ibu Rina)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $data = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->batita, $this->orangTua, [
            'tanggal_lahir' => today()->subMonths(20),
            'jenis_kelamin' => 'P',
        ]);
        $anak = $data['anak'];

        CatatanKesehatan::withoutEvents(fn () => CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Imunisasi dasar lengkap',
            'alergi' => 'Alergi susu sapi',
            'pantangan_makanan' => 'Keju dan mentega',
            'catatan' => 'Gunakan susu formula khusus',
        ]));

        PenjemputTerdaftar::withoutEvents(fn () => PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Rina Santoso',
            'hubungan' => 'Ibu',
            'no_hp' => '081355556666',
            'aktif' => true,
        ]));

        PenjemputTerdaftar::withoutEvents(fn () => PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Penjemput Nonaktif',
            'hubungan' => 'Paman',
            'no_hp' => '081300001111',
            'aktif' => false,
        ]));

        $this->actingAs($this->admin)
            ->get(route('admin.anak.detail', $anak))
            ->assertOk()
            ->assertSee('Aisyah Putri Santoso')
            ->assertSee('Perempuan')
            ->assertSee('1 tahun 8 bulan')
            ->assertSee('Batita')
            ->assertSee('12–23 bulan')
            ->assertSee('Aktif.')
            ->assertSee('Budi Santoso')
            ->assertSee('budi@contoh.test')
            ->assertSee('081234567890')
            ->assertSee('Jl. Melati No. 10 Bandung')
            ->assertSee('Pegawai Swasta')
            ->assertSee('081299990000 (Ibu Rina)')
            ->assertSee('Full Day')
            ->assertSee('Imunisasi dasar lengkap')
            ->assertSee('Alergi susu sapi')
            ->assertSee('Keju dan mentega')
            ->assertSee('Gunakan susu formula khusus')
            ->assertSee('Rina Santoso')
            ->assertSee('081355556666')
            ->assertSee('1 orang')
            ->assertDontSee('Penjemput Nonaktif')
            ->assertSeeHtml('href="'.route('admin.anak.index').'"')
            ->assertSeeHtml('href="'.route('admin.pendaftaran.detail', $data['pendaftaran']).'"');
    }

    public function test_detail_anak_draft_tidak_menampilkan_tautan_periksa_pendaftaran(): void
    {
        $data = $this->buatAnak('Naufal Draft', 'menunggu', 'draft', null, $this->orangTua, [
            'tanggal_lahir' => today()->subMonths(8),
            'jenis_kelamin' => 'L',
        ]);

        Livewire::actingAs($this->admin)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Naufal Draft')
            ->assertSee('Laki-laki')
            ->assertSee('8 bulan')
            ->assertSee('Menunggu.')
            ->assertSee('Belum ditetapkan')
            ->assertSee('Catatan kesehatan belum diisi.')
            ->assertSee('Belum ada penjemput terdaftar.')
            ->assertDontSee('Periksa pendaftaran');
    }

    public function test_detail_anak_nonaktif_menampilkan_alert_nonaktif(): void
    {
        $data = $this->buatAnak('Bima Satria', 'nonaktif', 'ditolak', null, $this->orangTua);

        Livewire::actingAs($this->admin)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Nonaktif.')
            ->assertSee('Data anak ini sedang berstatus nonaktif.');
    }

    public function test_halaman_detail_pendaftaran_admin_menautkan_ke_detail_anak(): void
    {
        $data = $this->buatAnak('Aisyah Putri Santoso', 'aktif', 'disetujui', $this->batita, $this->orangTua);

        Livewire::actingAs($this->admin)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $data['pendaftaran']->id])
            ->assertSee('Lihat detail anak')
            ->assertSeeHtml('href="'.route('admin.anak.detail', $data['anak']).'"');
    }

    public function test_tamu_orang_tua_dan_pengasuh_ditolak(): void
    {
        $data = $this->buatAnak('Aisyah Putri', 'aktif', 'disetujui', $this->batita, $this->orangTua);

        $this->get(route('admin.anak.index'))->assertRedirect(route('login'));
        $this->get(route('admin.anak.detail', $data['anak']))->assertRedirect(route('login'));

        foreach ([$this->orangTua, $this->pengasuh] as $penggunaLain) {
            $this->actingAs($penggunaLain)
                ->get(route('admin.anak.index'))
                ->assertForbidden();

            $this->actingAs($penggunaLain)
                ->get(route('admin.anak.detail', $data['anak']))
                ->assertForbidden();
        }
    }

    public function test_pengguna_tanpa_permission_ditolak_di_komponen_dan_aksi_livewire(): void
    {
        $data = $this->buatAnak('Aisyah Putri', 'aktif', 'disetujui', $this->batita, $this->orangTua);

        $halamanPilih = Livewire::actingAs($this->admin)->test(AnakIndex::class);
        $halamanReset = Livewire::actingAs($this->admin)->test(AnakIndex::class);

        $this->admin->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $halamanPilih->call('pilihStatus', 'aktif')->assertForbidden();
        $halamanReset->call('resetFilter')->assertForbidden();

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertForbidden();

        Livewire::actingAs($this->admin)
            ->test(AnakDetail::class, ['anak' => $data['anak']->id])
            ->assertForbidden();
    }
}
