<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\CatatanKesehatanDetail;
use App\Livewire\OrangTua\CatatanKesehatanIndex;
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

class CatatanKesehatanHapusTest extends TestCase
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
            'diajukan_pada' => $status === 'menunggu_verifikasi' ? now() : null,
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
            'alergi' => 'Susu sapi',
        ]);

        return compact('pendaftaran', 'anak', 'catatan');
    }

    public function test_tombol_hapus_hanya_muncul_bila_catatan_ada(): void
    {
        $data = $this->buatCatatan();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->assertSee('Hapus catatan');

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->assertSee('Hapus catatan kesehatan');

        $data['catatan']->delete();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->assertDontSee('Hapus catatan');

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->assertDontSee('Hapus catatan kesehatan');
    }

    public function test_daftar_memerlukan_konfirmasi_dan_batal_tidak_menghapus(): void
    {
        $data = $this->buatCatatan();

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->call('konfirmasiHapus', $data['anak']->id)
            ->assertSee('Hapus catatan kesehatan?')
            ->assertSee('Aisyah Putri Santoso')
            ->call('batalHapus')
            ->assertDontSee('Hapus catatan kesehatan?');

        $halaman->call('hapus')->assertNotFound();
        $this->assertDatabaseHas('catatan_kesehatan', ['id' => $data['catatan']->id]);
    }

    public function test_hapus_dari_daftar_tidak_menghapus_anak_dan_bisa_diisi_lagi(): void
    {
        $data = $this->buatCatatan();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->call('konfirmasiHapus', $data['anak']->id)
            ->call('hapus')
            ->assertSee('Catatan kesehatan Aisyah Putri Santoso berhasil dihapus.')
            ->assertSee('Isi catatan kesehatan')
            ->assertDontSee('Susu sapi');

        $this->assertDatabaseMissing('catatan_kesehatan', ['id' => $data['catatan']->id]);
        $this->assertDatabaseHas('anak', ['id' => $data['anak']->id]);
        $this->assertSame('disetujui', $data['pendaftaran']->fresh()->status);

        $baru = CatatanKesehatan::create(['anak_id' => $data['anak']->id, 'alergi' => 'Telur']);
        $this->assertNotSame($data['catatan']->id, $baru->id);
    }

    public function test_hapus_dari_detail_mengarahkan_ke_detail_yang_belum_diisi(): void
    {
        $data = $this->buatCatatan();

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->call('konfirmasiHapus')
            ->assertSee('Hapus catatan kesehatan?')
            ->call('hapus')
            ->assertRedirect(route('orang-tua.catatan-kesehatan.detail', $data['anak']));

        $this->assertSame('Catatan kesehatan Aisyah Putri Santoso berhasil dihapus.', session('sukses'));
        $this->assertDatabaseMissing('catatan_kesehatan', ['id' => $data['catatan']->id]);
        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.detail', $data['anak']))
            ->assertOk()
            ->assertSee('Catatan kesehatan belum diisi.');
    }

    public function test_penghapusan_catatan_pendaftaran_menunggu_mengembalikan_draft_dan_pengisian_ulang_mengajukan_lagi(): void
    {
        $data = $this->buatCatatan('menunggu_verifikasi');
        PenjemputTerdaftar::create([
            'anak_id' => $data['anak']->id,
            'nama_lengkap' => 'Budi Santoso',
            'hubungan' => 'Ayah',
            'no_hp' => '081234567890',
            'aktif' => true,
        ]);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->call('konfirmasiHapus')
            ->assertSee('Pendaftaran akan kembali ke Draft')
            ->call('hapus');

        $this->assertSame('draft', $data['pendaftaran']->fresh()->status);
        $this->assertNull($data['pendaftaran']->fresh()->diajukan_pada);
        $this->assertFalse($data['pendaftaran']->fresh()->dataLengkap());

        CatatanKesehatan::create(['anak_id' => $data['anak']->id, 'alergi' => 'Telur']);
        $this->assertSame('menunggu_verifikasi', $data['pendaftaran']->fresh()->status);
    }

    public function test_status_pendaftaran_yang_sudah_diputuskan_tidak_berubah(): void
    {
        foreach (['disetujui', 'ditolak'] as $status) {
            $data = $this->buatCatatan($status);

            Livewire::actingAs($this->orangTua)
                ->test(CatatanKesehatanIndex::class)
                ->call('konfirmasiHapus', $data['anak']->id)
                ->call('hapus');

            $this->assertSame($status, $data['pendaftaran']->fresh()->status);
        }
    }

    public function test_milik_orang_tua_lain_ditolak_404_pada_konfirmasi_dan_aksi(): void
    {
        $lain = User::factory()->create()->assignRole('orang_tua');
        $data = $this->buatCatatan('disetujui', $lain);

        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->call('konfirmasiHapus', $data['anak']->id)
            ->assertNotFound();

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.catatan-kesehatan.detail', $data['anak']))
            ->assertNotFound();

        $sendiri = $this->buatCatatan();
        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $sendiri['anak']->id])
            ->call('konfirmasiHapus');
        $sendiri['anak']->update(['orang_tua_id' => $lain->id]);

        $halaman->call('hapus')->assertNotFound();
        $this->assertDatabaseHas('catatan_kesehatan', ['id' => $sendiri['catatan']->id]);
    }

    public function test_catatan_yang_sudah_dihapus_saat_dialog_terbuka_tidak_menghapus_data_lain(): void
    {
        $data = $this->buatCatatan();
        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->call('konfirmasiHapus', $data['anak']->id);

        $data['catatan']->delete();
        $baru = CatatanKesehatan::create(['anak_id' => $data['anak']->id, 'alergi' => 'Telur']);

        $halaman->call('hapus')->assertNotFound();
        $this->assertDatabaseHas('catatan_kesehatan', ['id' => $baru->id]);
    }

    public function test_detail_tidak_menghapus_catatan_pengganti_dan_aksi_langsung_ditolak(): void
    {
        $data = $this->buatCatatan();
        Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->call('hapus')
            ->assertNotFound();

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->call('konfirmasiHapus');
        $data['catatan']->delete();
        $baru = CatatanKesehatan::create(['anak_id' => $data['anak']->id, 'alergi' => 'Telur']);

        $halaman->call('hapus')->assertNotFound();
        $this->assertDatabaseHas('catatan_kesehatan', ['id' => $baru->id]);
    }

    public function test_perubahan_pemilik_saat_dialog_daftar_terbuka_ditolak_404(): void
    {
        $data = $this->buatCatatan();
        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanIndex::class)
            ->call('konfirmasiHapus', $data['anak']->id);

        $lain = User::factory()->create()->assignRole('orang_tua');
        $data['anak']->update(['orang_tua_id' => $lain->id]);

        $halaman->call('hapus')->assertNotFound();
        $this->assertDatabaseHas('catatan_kesehatan', ['id' => $data['catatan']->id]);
    }

    public function test_tamu_role_lain_dan_permission_yang_dicabut_tidak_bisa_menghapus(): void
    {
        $data = $this->buatCatatan();

        $this->get(route('orang-tua.catatan-kesehatan.detail', $data['anak']))
            ->assertRedirect(route('login'));

        $this->actingAs($this->admin)
            ->get(route('orang-tua.catatan-kesehatan.detail', $data['anak']))
            ->assertForbidden();

        Livewire::actingAs($this->admin)
            ->test(CatatanKesehatanIndex::class)
            ->assertForbidden();

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(CatatanKesehatanDetail::class, ['anak' => $data['anak']->id])
            ->call('konfirmasiHapus');

        $this->orangTua->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $halaman->call('hapus')->assertForbidden();
        $this->assertDatabaseHas('catatan_kesehatan', ['id' => $data['catatan']->id]);
    }
}
