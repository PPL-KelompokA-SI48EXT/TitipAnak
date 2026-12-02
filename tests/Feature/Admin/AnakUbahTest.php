<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AnakDetail;
use App\Livewire\Admin\AnakIndex;
use App\Livewire\Admin\AnakUbah;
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
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** PBI-12d: Admin mengubah data anak, termasuk menetapkan kelompok usia, saat verifikasi. */
class AnakUbahTest extends TestCase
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
        string $namaAnak = 'Zidan Alfarizi',
        string $statusAnak = 'menunggu',
        string $statusPendaftaran = 'menunggu_verifikasi',
        ?KelompokUsia $kelompok = null,
        ?User $orangTua = null,
        int $usiaBulan = 18,
        array $atributAnak = [],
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
            'tanggal_lahir' => today()->subMonths($usiaBulan)->subDays(3),
            'jenis_kelamin' => 'L',
            'status' => $statusAnak,
            ...$atributAnak,
        ]));

        return ['pendaftaran' => $pendaftaran, 'anak' => $anak, 'orangTua' => $ortu];
    }

    /** Mengisi kelompok usia dengan $jumlah anak aktif milik orang tua baru. */
    private function isiKelompok(KelompokUsia $kelompok, int $jumlah): void
    {
        for ($i = 0; $i < $jumlah; $i++) {
            $ortu = User::factory()->create()->assignRole('orang_tua');
            $this->buatAnak("Anak Aktif {$i}", 'aktif', 'disetujui', $kelompok, $ortu);
        }
    }

    public function test_tautan_ubah_tampil_di_daftar_anak_detail_anak_dan_periksa_pendaftaran(): void
    {
        $data = $this->buatAnak('Zidan Alfarizi', 'menunggu', 'menunggu_verifikasi');
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakIndex::class)
            ->assertSeeHtml('href="'.route('admin.anak.ubah', $anak).'"');

        Livewire::actingAs($this->admin)
            ->test(AnakDetail::class, ['anak' => $anak->id])
            ->assertSee('Ubah data anak')
            ->assertSeeHtml('href="'.route('admin.anak.ubah', $anak).'"');

        Livewire::actingAs($this->admin)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $data['pendaftaran']->id])
            ->assertSee('Ubah data anak')
            ->assertSeeHtml('href="'.route('admin.anak.ubah', ['anak' => $anak, 'dari' => 'pendaftaran']).'"');
    }

    public function test_admin_dapat_membuka_halaman_ubah_data_anak_dengan_data_awal_dan_saran_usia(): void
    {
        $data = $this->buatAnak('Zidan Alfarizi', 'menunggu', 'menunggu_verifikasi', null, $this->orangTua, 18);
        $anak = $data['anak'];

        $this->actingAs($this->admin)
            ->get(route('admin.anak.ubah', $anak))
            ->assertOk()
            ->assertSee('Ubah Data Anak')
            ->assertSee('Zidan Alfarizi')
            ->assertSee('Budi Santoso')
            ->assertSee('Sedang dalam tahap verifikasi.')
            ->assertSee('(sesuai usia)')
            ->assertSee('Saran sesuai usia: Batita.');
    }

    public function test_admin_mengubah_data_anak_dan_menetapkan_kelompok_usia_saat_verifikasi(): void
    {
        $data = $this->buatAnak('Zidan Alfarisi', 'menunggu', 'menunggu_verifikasi', null, $this->orangTua, 18);
        $anak = $data['anak'];
        $tanggalBaru = today()->subMonths(26)->toDateString();

        Livewire::actingAs($this->admin)
            ->withQueryParams(['dari' => 'pendaftaran'])
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->assertSet('dari', 'pendaftaran')
            ->assertSee('Kembali ke Periksa Pendaftaran')
            ->set('nama_lengkap', '  Zidan Alfarizi Pratama  ')
            ->set('tanggal_lahir', $tanggalBaru)
            ->set('jenis_kelamin', 'P')
            ->set('kelompok_usia_id', (string) $this->toddler->id)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.pendaftaran.detail', $data['pendaftaran']));

        $anak->refresh();
        $this->assertSame('Zidan Alfarizi Pratama', $anak->nama_lengkap);
        $this->assertSame($tanggalBaru, $anak->tanggal_lahir->toDateString());
        $this->assertSame('P', $anak->jenis_kelamin);
        $this->assertSame($this->toddler->id, $anak->kelompok_usia_id);
        $this->assertSame('menunggu', $anak->status);
        $this->assertSame('menunggu_verifikasi', $data['pendaftaran']->fresh()->status);

        // Kelompok usia yang sudah ditetapkan otomatis dipilih di halaman Periksa Pendaftaran saat menyetujui.
        Livewire::actingAs($this->admin)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $data['pendaftaran']->id])
            ->assertSee('Zidan Alfarizi Pratama')
            ->assertSee('Toddler')
            ->assertSet('kelompok_usia_id', (string) $this->toddler->id)
            ->call('setujui')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.pendaftaran.index'));

        $this->assertSame('disetujui', $data['pendaftaran']->fresh()->status);
        $this->assertSame('aktif', $anak->fresh()->status);
        $this->assertSame($this->toddler->id, $anak->fresh()->kelompok_usia_id);
    }

    public function test_admin_dapat_mengubah_identitas_anak_menunggu_tanpa_menetapkan_kelompok_usia(): void
    {
        $data = $this->buatAnak('Zidan Typo', 'menunggu', 'menunggu_verifikasi', null, $this->orangTua, 18);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('nama_lengkap', 'Zidan Benar')
            ->set('kelompok_usia_id', '')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.anak.detail', $anak));

        $anak->refresh();
        $this->assertSame('Zidan Benar', $anak->nama_lengkap);
        $this->assertNull($anak->kelompok_usia_id);
        $this->assertSame('menunggu', $anak->status);
    }

    public function test_status_anak_tidak_bisa_diubah_menjadi_aktif_sebelum_pendaftaran_disetujui(): void
    {
        $data = $this->buatAnak('Zidan Menunggu', 'menunggu', 'menunggu_verifikasi', null, $this->orangTua, 18);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('status', 'aktif')
            ->set('kelompok_usia_id', (string) $this->batita->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $anak->refresh();
        $this->assertSame('menunggu', $anak->status);
        $this->assertSame($this->batita->id, $anak->kelompok_usia_id);
    }

    public function test_admin_dapat_mengubah_kelompok_usia_dan_status_anak_yang_sudah_disetujui(): void
    {
        $data = $this->buatAnak('Aisyah Putri', 'aktif', 'disetujui', $this->batita, $this->orangTua, 24, [
            'jenis_kelamin' => 'P',
        ]);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('kelompok_usia_id', (string) $this->toddler->id)
            ->set('status', 'nonaktif')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.anak.detail', $anak));

        $anak->refresh();
        $this->assertSame($this->toddler->id, $anak->kelompok_usia_id);
        $this->assertSame('nonaktif', $anak->status);
    }

    public function test_anak_aktif_wajib_memiliki_kelompok_usia(): void
    {
        $data = $this->buatAnak('Aisyah Putri', 'aktif', 'disetujui', $this->batita, $this->orangTua, 18);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('kelompok_usia_id', '')
            ->call('simpan')
            ->assertHasErrors(['kelompok_usia_id' => 'required'])
            ->assertSee('Pilih kelompok usia anak terlebih dahulu.');

        $this->assertSame($this->batita->id, $anak->fresh()->kelompok_usia_id);
    }

    public function test_tidak_bisa_memindahkan_atau_menetapkan_ke_kelompok_usia_yang_penuh(): void
    {
        $this->toddler->update(['kapasitas' => 2]);
        $this->isiKelompok($this->toddler, 2);

        $data = $this->buatAnak('Zidan Menunggu', 'menunggu', 'menunggu_verifikasi', null, $this->orangTua, 26);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('kelompok_usia_id', (string) $this->toddler->id)
            ->call('simpan')
            ->assertHasErrors('kelompok_usia_id')
            ->assertSee('Kelompok Toddler sudah penuh (2 dari 2 anak). Pilih kelompok lain.');

        $this->assertNull($anak->fresh()->kelompok_usia_id);
    }

    public function test_anak_aktif_di_kelompok_penuh_tetap_bisa_diubah_identitasnya(): void
    {
        $this->batita->update(['kapasitas' => 1]);
        $data = $this->buatAnak('Aisyah Lama', 'aktif', 'disetujui', $this->batita, $this->orangTua, 18);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('nama_lengkap', 'Aisyah Baru')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.anak.detail', $anak));

        $this->assertSame('Aisyah Baru', $anak->fresh()->nama_lengkap);
        $this->assertSame($this->batita->id, $anak->fresh()->kelompok_usia_id);
    }

    public function test_anak_nonaktif_tidak_bisa_diaktifkan_kembali_ke_kelompok_penuh(): void
    {
        $this->batita->update(['kapasitas' => 1]);
        $this->isiKelompok($this->batita, 1);

        $data = $this->buatAnak('Bima Nonaktif', 'nonaktif', 'disetujui', $this->batita, $this->orangTua, 18);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('status', 'aktif')
            ->call('simpan')
            ->assertHasErrors('kelompok_usia_id')
            ->assertSee('sudah penuh');

        $this->assertSame('nonaktif', $anak->fresh()->status);
    }

    public function test_validasi_formulir_menampilkan_pesan_bahasa_indonesia(): void
    {
        $data = $this->buatAnak('Aisyah Putri', 'aktif', 'disetujui', $this->batita, $this->orangTua, 18);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('nama_lengkap', '   ')
            ->set('tanggal_lahir', '')
            ->set('jenis_kelamin', '')
            ->set('kelompok_usia_id', '')
            ->call('simpan')
            ->assertHasErrors([
                'nama_lengkap' => 'required',
                'tanggal_lahir' => 'required',
                'jenis_kelamin' => 'required',
                'kelompok_usia_id' => 'required',
            ])
            ->assertSee('Nama lengkap anak wajib diisi.')
            ->assertSee('Tanggal lahir anak wajib diisi.')
            ->assertSee('Pilih jenis kelamin anak.')
            ->assertSee('Pilih kelompok usia anak terlebih dahulu.');

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('status', '')
            ->call('simpan')
            ->assertHasErrors(['status' => 'required'])
            ->assertSee('Pilih status anak.');

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('nama_lengkap', str_repeat('a', 101))
            ->set('tanggal_lahir', today()->addDay()->toDateString())
            ->set('jenis_kelamin', 'X')
            ->set('kelompok_usia_id', '9999')
            ->set('status', 'menunggu')
            ->call('simpan')
            ->assertHasErrors([
                'nama_lengkap' => 'max',
                'tanggal_lahir' => 'before_or_equal',
                'jenis_kelamin' => 'in',
                'kelompok_usia_id' => 'exists',
                'status' => 'in',
            ])
            ->assertSee('Nama lengkap anak maksimal 100 karakter.')
            ->assertSee('Tanggal lahir tidak boleh di masa depan.')
            ->assertSee('Pilih jenis kelamin Laki-laki atau Perempuan.')
            ->assertSee('Kelompok usia yang dipilih tidak ditemukan.')
            ->assertSee('Status anak yang dipilih tidak valid.');
    }

    public function test_observer_kelengkapan_tetap_berjalan_saat_admin_mengubah_anak_draft_lengkap(): void
    {
        $data = $this->buatAnak('Naufal Draft', 'menunggu', 'draft', null, $this->orangTua, 20);
        $anak = $data['anak'];

        CatatanKesehatan::withoutEvents(fn () => CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Sehat',
        ]));

        PenjemputTerdaftar::withoutEvents(fn () => PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Rina Santoso',
            'hubungan' => 'Ibu',
            'no_hp' => '081355556666',
            'aktif' => true,
        ]));

        $this->assertSame('draft', $data['pendaftaran']->fresh()->status);

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('nama_lengkap', 'Naufal Hakim')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('menunggu_verifikasi', $data['pendaftaran']->fresh()->status);
        $this->assertNotNull($data['pendaftaran']->fresh()->diajukan_pada);
    }

    public function test_anak_yang_dihapus_mengembalikan_404_dan_jika_dihapus_saat_diubah_kembali_ke_daftar(): void
    {
        $terhapus = $this->buatAnak('Naufal Dihapus', 'menunggu', 'draft');
        $terhapus['pendaftaran']->hapusDraft();

        $this->actingAs($this->admin)
            ->get(route('admin.anak.ubah', $terhapus['anak']))
            ->assertNotFound();

        $data = $this->buatAnak('Zidan Terbuka', 'menunggu', 'menunggu_verifikasi');
        $form = Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $data['anak']->id]);

        $data['anak']->delete();

        $form->set('nama_lengkap', 'Zidan Baru')
            ->call('simpan')
            ->assertRedirect(route('admin.anak.index'));

        $this->assertSame('Data anak ini sudah dihapus, perubahan tidak disimpan.', session('galat'));

        $this->actingAs($this->admin)
            ->withSession(['galat' => 'Data anak ini sudah dihapus, perubahan tidak disimpan.'])
            ->get(route('admin.anak.index'))
            ->assertOk()
            ->assertSee('Data anak ini sudah dihapus, perubahan tidak disimpan.');
    }

    public function test_isolasi_privasi_orang_tua_setelah_data_anak_diubah_admin(): void
    {
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');
        $data = $this->buatAnak('Zidan Lama', 'aktif', 'disetujui', $this->batita, $this->orangTua, 18);
        $anak = $data['anak'];

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('nama_lengkap', 'Zidan Diperbarui')
            ->set('kelompok_usia_id', (string) $this->toddler->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.detail', $anak))
            ->assertOk()
            ->assertSee('Zidan Diperbarui')
            ->assertSee('Toddler');

        $this->actingAs($orangTuaLain)
            ->get(route('orang-tua.anak.detail', $anak))
            ->assertNotFound();
    }

    public function test_tamu_orang_tua_pengasuh_dan_pengguna_tanpa_permission_ditolak(): void
    {
        $data = $this->buatAnak('Zidan Alfarizi', 'menunggu', 'menunggu_verifikasi');
        $anak = $data['anak'];

        $this->get(route('admin.anak.ubah', $anak))
            ->assertRedirect(route('login'));

        foreach ([$this->orangTua, $this->pengasuh] as $penggunaLain) {
            $this->actingAs($penggunaLain)
                ->get(route('admin.anak.ubah', $anak))
                ->assertForbidden();
        }

        $formSimpan = Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->set('nama_lengkap', 'Tidak Boleh Tersimpan');

        $formRender = Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id]);

        $this->admin->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $formSimpan->call('simpan')->assertForbidden();
        $formRender->set('nama_lengkap', 'Tidak Boleh Render')->assertForbidden();

        Livewire::actingAs($this->admin)
            ->test(AnakUbah::class, ['anak' => $anak->id])
            ->assertForbidden();

        $this->assertSame('Zidan Alfarizi', $anak->fresh()->nama_lengkap);
    }
}
