<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AnakDetail;
use App\Livewire\Admin\AnakIndex;
use App\Livewire\OrangTua\AnakBuat;
use App\Livewire\OrangTua\AnakIndex as OrangTuaAnakIndex;
use App\Livewire\OrangTua\PendaftaranBuat;
use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\IzinPenjemputan;
use App\Models\Kehadiran;
use App\Models\KelompokUsia;
use App\Models\LaporanHarian;
use App\Models\LaporanInsiden;
use App\Models\LaporanPerkembangan;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** PBI-12e: Admin menghapus data anak yang salah input atau tidak jadi mendaftar. */
class AnakHapusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengasuh;

    private User $orangTua;

    private PaketLayanan $paket;

    private KelompokUsia $batita;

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
    }

    /**
     * Membuat pendaftaran beserta anak tanpa memicu observer kelengkapan.
     *
     * @return array{pendaftaran: Pendaftaran, anak: Anak, orangTua: User}
     */
    private function buatAnak(
        string $namaAnak = 'Zidan Alfarizi',
        string $statusAnak = 'menunggu',
        string $statusPendaftaran = 'menunggu_verifikasi',
        ?KelompokUsia $kelompok = null,
        ?User $orangTua = null,
    ): array {
        $ortu = $orangTua ?? $this->orangTua;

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
            'jenis_kelamin' => 'L',
            'status' => $statusAnak,
        ]));

        return ['pendaftaran' => $pendaftaran, 'anak' => $anak, 'orangTua' => $ortu];
    }

    public function test_tombol_hapus_hanya_tampil_untuk_anak_yang_boleh_dihapus(): void
    {
        $draft = $this->buatAnak('Naufal Draft', 'menunggu', 'draft');
        $menunggu = $this->buatAnak('Zidan Menunggu', 'menunggu', 'menunggu_verifikasi');
        $ditolak = $this->buatAnak('Bima Ditolak', 'nonaktif', 'ditolak');
        $aktif = $this->buatAnak('Aisyah Aktif', 'aktif', 'disetujui', $this->batita);
        $nonaktifDisetujui = $this->buatAnak('Rafi Nonaktif', 'nonaktif', 'disetujui', $this->batita);

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertSee('aria-label="Hapus data anak Naufal Draft"', false)
            ->assertSee('aria-label="Hapus data anak Zidan Menunggu"', false)
            ->assertSee('aria-label="Hapus data anak Bima Ditolak"', false)
            ->assertDontSee('aria-label="Hapus data anak Aisyah Aktif"', false)
            ->assertDontSee('aria-label="Hapus data anak Rafi Nonaktif"', false);

        foreach ([$draft, $menunggu, $ditolak] as $boleh) {
            Livewire::actingAs($this->admin)
                ->test(AnakDetail::class, ['anak' => $boleh['anak']->id])
                ->assertSee('Hapus data anak');
        }

        foreach ([$aktif, $nonaktifDisetujui] as $tidakBoleh) {
            Livewire::actingAs($this->admin)
                ->test(AnakDetail::class, ['anak' => $tidakBoleh['anak']->id])
                ->assertDontSee('Hapus data anak?');
        }
    }

    public function test_admin_dapat_membuka_dan_membatalkan_dialog_konfirmasi_hapus(): void
    {
        $data = $this->buatAnak('Zidan Alfarizi', 'menunggu', 'menunggu_verifikasi');
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertDontSee('Hapus data anak?')
            ->call('konfirmasiHapus', $anak->id)
            ->assertSet('hapusId', $anak->id)
            ->assertSee('Hapus data anak?')
            ->assertSee('Zidan Alfarizi')
            ->assertSee('Budi Santoso')
            ->assertSee('Full Day')
            ->assertSee('Menunggu Verifikasi')
            ->call('batalHapus')
            ->assertSet('hapusId', null)
            ->assertDontSee('Hapus data anak?');

        $this->assertDatabaseHas('anak', ['id' => $anak->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('pendaftaran', ['id' => $data['pendaftaran']->id, 'deleted_at' => null]);
    }

    public function test_admin_dapat_menghapus_data_anak_dari_halaman_daftar_untuk_draft_menunggu_dan_ditolak(): void
    {
        $draft = $this->buatAnak('Naufal Draft', 'menunggu', 'draft');
        $menunggu = $this->buatAnak('Zidan Menunggu', 'menunggu', 'menunggu_verifikasi');
        $ditolak = $this->buatAnak('Bima Ditolak', 'nonaktif', 'ditolak');
        $aktif = $this->buatAnak('Aisyah Aktif', 'aktif', 'disetujui', $this->batita);

        CatatanKesehatan::withoutEvents(fn () => CatatanKesehatan::create([
            'anak_id' => $menunggu['anak']->id,
            'riwayat_medis' => 'Sehat',
        ]));
        PenjemputTerdaftar::withoutEvents(fn () => PenjemputTerdaftar::create([
            'anak_id' => $menunggu['anak']->id,
            'nama_lengkap' => 'Rina Santoso',
            'hubungan' => 'Ibu',
            'no_hp' => '081355556666',
            'aktif' => true,
        ]));

        foreach ([$draft, $menunggu, $ditolak] as $item) {
            Livewire::actingAs($this->admin)
                ->test(AnakIndex::class)
                ->call('konfirmasiHapus', $item['anak']->id)
                ->call('hapus')
                ->assertSet('hapusId', null)
                ->assertSee("Data anak {$item['anak']->nama_lengkap} berhasil dihapus.")
                ->assertDontSeeHtml('wire:key="anak-'.$item['anak']->id.'"');

            $this->assertSoftDeleted('anak', ['id' => $item['anak']->id]);
            $this->assertSoftDeleted('pendaftaran', ['id' => $item['pendaftaran']->id]);
        }

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertDontSee('Naufal Draft')
            ->assertDontSee('Zidan Menunggu')
            ->assertDontSee('Bima Ditolak')
            ->assertSee('Aisyah Aktif');

        // Data anak aktif dan relasi pendukung tetap utuh di database.
        $this->assertDatabaseHas('anak', ['id' => $aktif['anak']->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('catatan_kesehatan', ['anak_id' => $menunggu['anak']->id]);
        $this->assertDatabaseHas('penjemput_terdaftar', ['anak_id' => $menunggu['anak']->id]);
    }

    public function test_admin_dapat_menghapus_data_anak_dari_halaman_detail(): void
    {
        $data = $this->buatAnak('Zidan Salah Input', 'menunggu', 'menunggu_verifikasi');
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakDetail::class, ['anak' => $anak->id])
            ->assertSee('Hapus data anak?')
            ->call('konfirmasiHapus')
            ->assertSet('konfirmasiHapusTerbuka', true)
            ->assertSee('Ya, hapus')
            ->call('batalHapus')
            ->assertSet('konfirmasiHapusTerbuka', false)
            ->call('konfirmasiHapus')
            ->call('hapus')
            ->assertRedirect(route('admin.anak.index'));

        $this->assertSame('Data anak Zidan Salah Input berhasil dihapus.', session('sukses'));
        $this->assertSoftDeleted('anak', ['id' => $anak->id]);
        $this->assertSoftDeleted('pendaftaran', ['id' => $data['pendaftaran']->id]);

        $this->actingAs($this->admin)->get(route('admin.anak.detail', $anak))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.anak.ubah', $anak))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.pendaftaran.detail', $data['pendaftaran']))->assertNotFound();
    }

    public function test_setelah_dihapus_tidak_tampil_di_orang_tua_privasi_terjaga_dan_bisa_daftar_baru(): void
    {
        $orangTuaLain = User::factory()->create(['nama' => 'Siti Aminah'])->assignRole('orang_tua');
        $dihapus = $this->buatAnak('Zidan Batal', 'menunggu', 'draft', null, $this->orangTua);
        $anakLain = $this->buatAnak('Rafi Milik Lain', 'aktif', 'disetujui', $this->batita, $orangTuaLain);

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->call('konfirmasiHapus', $dihapus['anak']->id)
            ->call('hapus');

        // Anak yang dihapus dan draft-nya tidak muncul lagi di halaman orang tua (tidak meninggalkan draft rusak).
        Livewire::actingAs($this->orangTua)
            ->test(OrangTuaAnakIndex::class)
            ->assertDontSee('Zidan Batal')
            ->assertDontSee('Tambah data anak');

        $this->actingAs($this->orangTua)->get(route('orang-tua.anak.detail', $dihapus['anak']))->assertNotFound();
        $this->actingAs($this->orangTua)->get(route('orang-tua.pendaftaran.detail', $dihapus['pendaftaran']))->assertNotFound();

        // Isolasi privasi (NFR-03): data milik orang tua lain tetap 404.
        $this->actingAs($this->orangTua)->get(route('orang-tua.anak.detail', $anakLain['anak']))->assertNotFound();
        $this->actingAs($orangTuaLain)->get(route('orang-tua.anak.detail', $dihapus['anak']))->assertNotFound();

        // Orang tua dapat membuat pendaftaran baru dan mengisi data anak tanpa terhalang unique pendaftaran_id.
        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranBuat::class)
            ->set('paket_layanan_id', (string) $this->paket->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $pendaftaranBaru = Pendaftaran::query()
            ->where('orang_tua_id', $this->orangTua->id)
            ->latest('id')
            ->firstOrFail();

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $pendaftaranBaru->id])
            ->set('nama_lengkap', 'Zidan Benar')
            ->set('tanggal_lahir', today()->subMonths(18)->toDateString())
            ->set('jenis_kelamin', 'L')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('anak', [
            'pendaftaran_id' => $pendaftaranBaru->id,
            'nama_lengkap' => 'Zidan Benar',
            'deleted_at' => null,
        ]);
    }

    public function test_anak_aktif_dan_pendaftaran_disetujui_tidak_dapat_dihapus(): void
    {
        $aktif = $this->buatAnak('Aisyah Aktif', 'aktif', 'disetujui', $this->batita);
        $nonaktifDisetujui = $this->buatAnak('Rafi Nonaktif', 'nonaktif', 'disetujui', $this->batita);

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->call('konfirmasiHapus', $aktif['anak']->id)
            ->assertSet('hapusId', null)
            ->assertSee('Data anak yang berstatus Aktif tidak dapat dihapus.');

        Livewire::actingAs($this->admin)
            ->test(AnakDetail::class, ['anak' => $aktif['anak']->id])
            ->call('konfirmasiHapus')
            ->assertSet('konfirmasiHapusTerbuka', false)
            ->call('hapus')
            ->assertNoRedirect()
            ->assertSee('Data anak yang berstatus Aktif tidak dapat dihapus.');

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->call('konfirmasiHapus', $nonaktifDisetujui['anak']->id)
            ->assertSet('hapusId', null)
            ->assertSee('Data anak dengan pendaftaran yang sudah Disetujui tidak dapat dihapus.');

        $this->assertDatabaseHas('anak', ['id' => $aktif['anak']->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('anak', ['id' => $nonaktifDisetujui['anak']->id, 'deleted_at' => null]);
    }

    public function test_anak_dengan_riwayat_operasional_atau_tagihan_tidak_dapat_dihapus(): void
    {
        $kasus = [
            'kehadiran' => function (Anak $anak): void {
                Kehadiran::create([
                    'anak_id' => $anak->id,
                    'tanggal' => today()->toDateString(),
                    'check_in_pada' => now(),
                    'kondisi_check_in' => 'Sehat',
                    'check_in_oleh_id' => $this->pengasuh->id,
                ]);
            },
            'laporan_harian' => function (Anak $anak): void {
                LaporanHarian::create([
                    'anak_id' => $anak->id,
                    'pengasuh_id' => $this->pengasuh->id,
                    'tanggal' => today()->toDateString(),
                    'status_makan' => 'baik',
                    'suasana_hati' => 'ceria',
                ]);
            },
            'laporan_insiden' => function (Anak $anak): void {
                LaporanInsiden::create([
                    'anak_id' => $anak->id,
                    'pengasuh_id' => $this->pengasuh->id,
                    'waktu_kejadian' => now(),
                    'judul' => 'Terjatuh ringan',
                    'deskripsi' => 'Lutut lecet saat bermain.',
                    'tindakan' => 'Dibersihkan dan diplester.',
                ]);
            },
            'laporan_perkembangan' => function (Anak $anak): void {
                LaporanPerkembangan::create([
                    'anak_id' => $anak->id,
                    'pengasuh_id' => $this->pengasuh->id,
                    'periode_bulan' => today()->startOfMonth()->toDateString(),
                    'catatan_umum' => 'Berkembang baik.',
                ]);
            },
            'izin_penjemputan' => function (Anak $anak): void {
                IzinPenjemputan::create([
                    'anak_id' => $anak->id,
                    'diajukan_oleh_id' => $this->orangTua->id,
                    'nama_penjemput' => 'Paman Hendra',
                    'path_foto_identitas' => 'izin/hendra.jpg',
                    'alasan' => 'Orang tua lembur',
                    'tanggal_jemput' => today()->toDateString(),
                    'status' => IzinPenjemputan::STATUS_MENUNGGU,
                ]);
            },
            'tagihan' => function (Anak $anak): void {
                Tagihan::create([
                    'pendaftaran_id' => $anak->pendaftaran_id,
                    'nomor_tagihan' => 'INV-'.$anak->id.'-001',
                    'jumlah' => 2500000,
                    'status' => 'belum_lunas',
                    'diterbitkan_pada' => now(),
                ]);
            },
        ];

        foreach ($kasus as $namaKasus => $buatRiwayat) {
            $data = $this->buatAnak("Anak {$namaKasus}", 'menunggu', 'menunggu_verifikasi');
            $anak = $data['anak'];
            $buatRiwayat($anak);

            $this->assertFalse($anak->bisaDihapus(), "Anak dengan {$namaKasus} tidak boleh bisa dihapus.");

            Livewire::actingAs($this->admin)
                ->test(AnakIndex::class)
                ->assertDontSee("aria-label=\"Hapus data anak Anak {$namaKasus}\"", false)
                ->call('konfirmasiHapus', $anak->id)
                ->assertSet('hapusId', null)
                ->assertSee('sudah memiliki riwayat tagihan, kehadiran, izin penjemputan, atau laporan.');

            $this->assertNotNull($anak->hapusOlehAdmin());
            $this->assertDatabaseHas('anak', ['id' => $anak->id, 'deleted_at' => null]);
            $this->assertDatabaseHas('pendaftaran', ['id' => $data['pendaftaran']->id, 'deleted_at' => null]);
        }
    }

    public function test_race_condition_disetujui_atau_dihapus_dari_tab_lain_saat_dialog_terbuka(): void
    {
        // Kasus 1: pendaftaran disetujui dari tab lain saat dialog hapus di AnakIndex terbuka.
        $disetujuiLain = $this->buatAnak('Zidan Disetujui', 'menunggu', 'menunggu_verifikasi');
        $dialogIndex = Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->call('konfirmasiHapus', $disetujuiLain['anak']->id)
            ->assertSet('hapusId', $disetujuiLain['anak']->id);

        $disetujuiLain['pendaftaran']->setujui($this->batita, $this->admin);

        $dialogIndex->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('Data anak yang berstatus Aktif tidak dapat dihapus.');

        $this->assertDatabaseHas('anak', ['id' => $disetujuiLain['anak']->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('pendaftaran', ['id' => $disetujuiLain['pendaftaran']->id, 'deleted_at' => null]);

        // Kasus 2: anak sudah dihapus dari tab lain saat dialog hapus di AnakIndex terbuka.
        $sudahHilang = $this->buatAnak('Naufal Hilang', 'menunggu', 'draft');
        $dialogHilang = Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->call('konfirmasiHapus', $sudahHilang['anak']->id);

        $sudahHilang['pendaftaran']->hapusDraft();

        $dialogHilang->call('hapus')
            ->assertSet('hapusId', null)
            ->assertSee('Data anak sudah tidak ada atau sudah dihapus sebelumnya.');

        // Kasus 3: anak sudah dihapus saat halaman AnakDetail terbuka.
        $detailHilang = $this->buatAnak('Bima Hilang', 'menunggu', 'ditolak');
        $halamanDetail = Livewire::actingAs($this->admin)
            ->test(AnakDetail::class, ['anak' => $detailHilang['anak']->id])
            ->call('konfirmasiHapus');

        $detailHilang['anak']->hapusOlehAdmin();

        $halamanDetail->call('hapus')
            ->assertRedirect(route('admin.anak.index'));
        $this->assertSame('Data anak sudah tidak ada atau sudah dihapus sebelumnya.', session('galat'));
    }

    public function test_observer_kelengkapan_aman_terhadap_anak_yang_sudah_dihapus(): void
    {
        $data = $this->buatAnak('Naufal Dihapus', 'menunggu', 'draft');
        $anak = $data['anak'];

        $this->assertNull($anak->hapusOlehAdmin());

        CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Sehat',
        ]);
        PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Rina Santoso',
            'hubungan' => 'Ibu',
            'no_hp' => '081355556666',
            'aktif' => true,
        ]);

        $pendaftaranTrashed = Pendaftaran::withTrashed()->findOrFail($data['pendaftaran']->id);
        $this->assertNotNull($pendaftaranTrashed->deleted_at);
        $this->assertSame('draft', $pendaftaranTrashed->status);
    }

    public function test_hapus_id_terkunci_tidak_bisa_diubah_dari_klien(): void
    {
        $data = $this->buatAnak('Zidan Terkunci', 'menunggu', 'menunggu_verifikasi');

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->set('hapusId', $data['anak']->id);
    }

    public function test_pengguna_tanpa_permission_ditolak_saat_menghapus_data_anak(): void
    {
        $data = $this->buatAnak('Zidan Dilindungi', 'menunggu', 'menunggu_verifikasi');
        $anak = $data['anak'];

        $indexKonfirmasi = Livewire::actingAs($this->admin)->test(AnakIndex::class);
        $indexBatal = Livewire::actingAs($this->admin)->test(AnakIndex::class)->call('konfirmasiHapus', $anak->id);
        $indexHapus = Livewire::actingAs($this->admin)->test(AnakIndex::class)->call('konfirmasiHapus', $anak->id);

        $detailKonfirmasi = Livewire::actingAs($this->admin)->test(AnakDetail::class, ['anak' => $anak->id]);
        $detailBatal = Livewire::actingAs($this->admin)->test(AnakDetail::class, ['anak' => $anak->id])->call('konfirmasiHapus');
        $detailHapus = Livewire::actingAs($this->admin)->test(AnakDetail::class, ['anak' => $anak->id])->call('konfirmasiHapus');

        $this->admin->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $indexKonfirmasi->call('konfirmasiHapus', $anak->id)->assertForbidden();
        $indexBatal->call('batalHapus')->assertForbidden();
        $indexHapus->call('hapus')->assertForbidden();

        $detailKonfirmasi->call('konfirmasiHapus')->assertForbidden();
        $detailBatal->call('batalHapus')->assertForbidden();
        $detailHapus->call('hapus')->assertForbidden();

        foreach ([$this->orangTua, $this->pengasuh] as $penggunaLain) {
            Livewire::actingAs($penggunaLain)->test(AnakIndex::class)->assertForbidden();
            Livewire::actingAs($penggunaLain)->test(AnakDetail::class, ['anak' => $anak->id])->assertForbidden();
        }

        $this->assertDatabaseHas('anak', ['id' => $anak->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('pendaftaran', ['id' => $data['pendaftaran']->id, 'deleted_at' => null]);
    }
}
