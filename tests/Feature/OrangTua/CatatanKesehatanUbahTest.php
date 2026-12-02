<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\AnakDetail;
use App\Livewire\OrangTua\CatatanKesehatanDetail;
use App\Livewire\OrangTua\CatatanKesehatanIndex;
use App\Livewire\OrangTua\CatatanKesehatanUbah;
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

class CatatanKesehatanUbahTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;

    private User $admin;

    private PaketLayanan $paket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->admin = User::factory()->create()->assignRole('admin');
        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day', 'deskripsi' => 'Senin sampai Jumat.', 'harga' => 2500000, 'aktif' => true,
        ]);
    }

    /** @return array{pendaftaran: Pendaftaran, anak: Anak, catatan: CatatanKesehatan} */
    private function buatCatatan(string $status = 'disetujui', ?User $pemilik = null): array
    {
        $pemilik ??= $this->orangTua;
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $pemilik->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => $status,
        ]);
        $anak = Anak::create([
            'pendaftaran_id' => $pendaftaran->id,
            'orang_tua_id' => $pemilik->id,
            'nama_lengkap' => 'Aisyah Putri Santoso',
            'tanggal_lahir' => today()->subYears(2),
            'jenis_kelamin' => 'P',
            'status' => $status === 'disetujui' ? 'aktif' : 'menunggu',
        ]);
        $catatan = CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Asma ringan',
            'alergi' => 'Susu sapi',
            'pantangan_makanan' => 'Keju',
            'catatan' => 'Bawa inhaler',
        ]);

        return compact('pendaftaran', 'anak', 'catatan');
    }

    public function test_tautan_ubah_muncul_pada_daftar_detail_dan_data_anak(): void
    {
        $data = $this->buatCatatan();
        $anak = $data['anak'];

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.ubah', ['anak' => $anak, 'dari' => 'catatan-kesehatan']).'"');

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $anak->id])
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.ubah', $anak).'"');

        Livewire::actingAs($this->orangTua)
            ->test(AnakDetail::class, ['anak' => $anak->id])
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.ubah', ['anak' => $anak, 'dari' => 'anak']).'"');
    }

    public function test_form_memuat_nilai_tersimpan_dan_konteks_kembali(): void
    {
        $data = $this->buatCatatan();

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.ubah', $data['anak']))
            ->assertOk()
            ->assertSee('Ubah Catatan Kesehatan')
            ->assertSee('Simpan perubahan')
            ->assertSee('Asma ringan')
            ->assertSee('Susu sapi')
            ->assertSee('Keju')
            ->assertSee('Bawa inhaler')
            ->assertSeeHtml('href="'.route('orang-tua.catatan-kesehatan.detail', $data['anak']).'"');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.ubah', ['anak' => $data['anak'], 'dari' => 'pendaftaran']))
            ->assertOk()
            ->assertSee('Kembali ke Status Pendaftaran')
            ->assertSeeHtml('href="'.route('orang-tua.pendaftaran.detail', $data['pendaftaran']).'"');
    }

    public function test_perubahan_tersimpan_pada_catatan_yang_sama_dan_status_disetujui_tetap(): void
    {
        $data = $this->buatCatatan();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
            ->set('riwayat_medis', '  Asma terkontrol  ')
            ->set('alergi', '  Kacang  ')
            ->set('pantangan_makanan', '')
            ->set('catatan', '  Inhaler di tas  ')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.catatan-kesehatan.detail', $data['anak']));

        $this->assertDatabaseCount('catatan_kesehatan', 1);
        $this->assertDatabaseHas('catatan_kesehatan', [
            'id' => $data['catatan']->id,
            'anak_id' => $data['anak']->id,
            'riwayat_medis' => 'Asma terkontrol',
            'alergi' => 'Kacang',
            'pantangan_makanan' => null,
            'catatan' => 'Inhaler di tas',
        ]);
        $this->assertSame('disetujui', $data['pendaftaran']->fresh()->status);
    }

    public function test_catatan_dapat_diubah_menjadi_tanpa_kondisi_khusus(): void
    {
        $data = $this->buatCatatan();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
            ->set('riwayat_medis', ' ')
            ->set('alergi', '')
            ->set('pantangan_makanan', '')
            ->set('catatan', '')
            ->set('tidak_ada_kondisi_khusus', true)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertTrue($data['catatan']->fresh()->tanpaKondisiKhusus());
        $this->assertDatabaseCount('catatan_kesehatan', 1);
    }

    public function test_empat_kolom_kosong_harus_dikonfirmasi_dan_teks_berisi_tidak_boleh_dikonfirmasi(): void
    {
        $data = $this->buatCatatan();
        $form = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id]);

        $form->set('riwayat_medis', '')
            ->set('alergi', '')
            ->set('pantangan_makanan', '')
            ->set('catatan', '')
            ->set('tidak_ada_kondisi_khusus', false)
            ->call('simpan')
            ->assertHasErrors(['tidak_ada_kondisi_khusus' => 'accepted'])
            ->assertSee('Isi minimal satu informasi kesehatan anak, atau centang konfirmasi jika anak tidak memiliki kondisi khusus.');

        $form->set('alergi', 'Telur')
            ->set('tidak_ada_kondisi_khusus', true)
            ->call('simpan')
            ->assertHasErrors(['tidak_ada_kondisi_khusus' => 'declined'])
            ->assertSee('Hapus centang konfirmasi bila mengisi informasi kesehatan anak.');

        $this->assertSame('Susu sapi', $data['catatan']->fresh()->alergi);
    }

    public function test_batas_karakter_setiap_kolom_dengan_pesan_bahasa_indonesia(): void
    {
        $data = $this->buatCatatan();
        $terlaluPanjang = str_repeat('a', CatatanKesehatan::MAKS_KARAKTER + 1);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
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

        $this->assertSame('Susu sapi', $data['catatan']->fresh()->alergi);
    }

    public function test_perubahan_catatan_memicu_observer_untuk_mengajukan_draft_lengkap(): void
    {
        $data = $this->buatCatatan('draft');
        PenjemputTerdaftar::withoutEvents(fn () => PenjemputTerdaftar::create([
            'anak_id' => $data['anak']->id,
            'nama_lengkap' => 'Budi Santoso',
            'hubungan' => 'Ayah',
            'no_hp' => '081234567890',
            'aktif' => true,
        ]));

        $this->assertSame('draft', $data['pendaftaran']->fresh()->status);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
            ->set('alergi', 'Kacang')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('menunggu_verifikasi', $data['pendaftaran']->fresh()->status);
    }

    public function test_catatan_dapat_diubah_pada_setiap_status_pendaftaran(): void
    {
        foreach (['draft', 'menunggu_verifikasi', 'ditolak', 'disetujui'] as $status) {
            $data = $this->buatCatatan($status);

            Livewire::actingAs($this->orangTua)
                ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
                ->set('alergi', 'Alergi baru '.$status)
                ->call('simpan')
                ->assertHasNoErrors();

            $this->assertSame('Alergi baru '.$status, $data['catatan']->fresh()->alergi);
            $this->assertSame($status, $data['pendaftaran']->fresh()->status);
        }
    }

    public function test_catatan_belum_ada_diarahkan_ke_form_isi(): void
    {
        $data = $this->buatCatatan();
        $data['catatan']->delete();

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.ubah', $data['anak']))
            ->assertRedirect(route('orang-tua.catatan-kesehatan.buat', ['anak' => $data['anak'], 'dari' => 'catatan-kesehatan-detail']));
    }

    public function test_catatan_yang_dihapus_saat_form_terbuka_tidak_dibuat_ulang(): void
    {
        $data = $this->buatCatatan();
        $form = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id]);
        $data['catatan']->delete();

        $form->set('alergi', 'Kacang')->call('simpan')
            ->assertRedirect(route('orang-tua.catatan-kesehatan.buat', ['anak' => $data['anak'], 'dari' => 'catatan-kesehatan-detail']));

        $this->assertDatabaseCount('catatan_kesehatan', 0);
    }

    public function test_milik_orang_tua_lain_dan_anak_terhapus_diperlakukan_404(): void
    {
        $lain = User::factory()->create()->assignRole('orang_tua');
        $milikLain = $this->buatCatatan('disetujui', $lain);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.ubah', $milikLain['anak']))
            ->assertNotFound();

        $milikSendiri = $this->buatCatatan();
        $form = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $milikSendiri['anak']->id])
            ->set('alergi', 'Kacang');
        $milikSendiri['anak']->delete();

        $form->call('simpan')->assertNotFound();
        $this->assertSame('Susu sapi', $milikSendiri['catatan']->fresh()->alergi);
    }

    public function test_perubahan_pemilik_saat_form_terbuka_menghasilkan_404_tanpa_mengubah_catatan(): void
    {
        $data = $this->buatCatatan();
        $form = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
            ->set('alergi', 'Kacang');

        $lain = User::factory()->create()->assignRole('orang_tua');
        $data['anak']->update(['orang_tua_id' => $lain->id]);

        $form->call('simpan')->assertNotFound();
        $this->assertSame('Susu sapi', $data['catatan']->fresh()->alergi);
    }

    public function test_role_lain_tamu_dan_permission_yang_dicabut_ditolak(): void
    {
        $data = $this->buatCatatan();

        $this->get(route('orang-tua.catatan-kesehatan.ubah', $data['anak']))
            ->assertRedirect(route('login'));

        $this->actingAs($this->admin)
            ->get(route('orang-tua.catatan-kesehatan.ubah', $data['anak']))
            ->assertForbidden();

        $form = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
            ->set('alergi', 'Kacang');

        $this->orangTua->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $form->call('simpan')->assertForbidden();
        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanUbah::class, ['anak' => $data['anak']->id])
            ->assertForbidden();
        $this->assertSame('Susu sapi', $data['catatan']->fresh()->alergi);
    }
}
