<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\AnakBuat;
use App\Livewire\OrangTua\PendaftaranDetail;
use App\Models\Anak;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** PBI-12a: Orang tua menambahkan data anak (nama, tanggal lahir, jenis kelamin) pada pendaftaran. */
class AnakBuatTest extends TestCase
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

    private function buatPendaftaran(string $status = 'draft', ?User $pemilik = null): Pendaftaran
    {
        return Pendaftaran::create([
            'orang_tua_id' => ($pemilik ?? $this->orangTua)->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => $status,
            'diajukan_pada' => $status === 'draft' ? null : now()->subDay(),
        ]);
    }

    public function test_halaman_status_draft_menampilkan_tautan_tambah_data_anak(): void
    {
        $p = $this->buatPendaftaran('draft');

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $p->id])
            ->assertSee('Tambah data anak')
            ->assertSeeHtml('href="'.route('orang-tua.anak.buat', $p).'"');
    }

    public function test_orang_tua_dapat_membuka_halaman_tambah_data_anak(): void
    {
        $p = $this->buatPendaftaran('draft');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.buat', $p))
            ->assertOk()
            ->assertSee('Tambah Data Anak')
            ->assertSee('Full Day')
            ->assertSee('Kelompok usia belum perlu dipilih.');
    }

    public function test_orang_tua_menambahkan_data_anak_pada_pendaftaran_draft(): void
    {
        $p = $this->buatPendaftaran('draft');
        $tanggalLahir = today()->subMonths(24)->toDateString();

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id])
            ->set('nama_lengkap', '  Aisyah Putri Santoso  ')
            ->set('tanggal_lahir', $tanggalLahir)
            ->set('jenis_kelamin', 'P')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.pendaftaran.detail', $p));

        $anak = Anak::where('pendaftaran_id', $p->id)->first();
        $this->assertNotNull($anak);
        $this->assertSame($this->orangTua->id, $anak->orang_tua_id);
        $this->assertNull($anak->kelompok_usia_id);
        $this->assertSame('Aisyah Putri Santoso', $anak->nama_lengkap);
        $this->assertSame($tanggalLahir, $anak->tanggal_lahir->toDateString());
        $this->assertSame('P', $anak->jenis_kelamin);
        $this->assertSame('menunggu', $anak->status);

        $p->refresh();
        $this->assertSame('draft', $p->status);
        $this->assertTrue($p->kelengkapan()['anak']['lengkap']);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.pendaftaran.detail', $p))
            ->assertOk()
            ->assertSee('Aisyah Putri Santoso')
            ->assertSee('Perempuan')
            ->assertSee('Belum ditetapkan')
            ->assertSee('1 dari 3 lengkap')
            ->assertDontSee('Tambah data anak')
            ->assertSee('Tambah penjemput');
    }

    public function test_semua_kolom_wajib_diisi_dengan_pesan_bahasa_indonesia(): void
    {
        $p = $this->buatPendaftaran('draft');

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id])
            ->call('simpan')
            ->assertHasErrors([
                'nama_lengkap' => 'required',
                'tanggal_lahir' => 'required',
                'jenis_kelamin' => 'required',
            ])
            ->assertSee('Nama lengkap anak wajib diisi.')
            ->assertSee('Tanggal lahir anak wajib diisi.')
            ->assertSee('Pilih jenis kelamin anak.');

        $this->assertDatabaseCount('anak', 0);
    }

    public function test_nama_hanya_spasi_dan_melebihi_batas_ditolak(): void
    {
        $p = $this->buatPendaftaran('draft');
        $tanggalLahir = today()->subYear()->toDateString();

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id])
            ->set('nama_lengkap', '     ')
            ->set('tanggal_lahir', $tanggalLahir)
            ->set('jenis_kelamin', 'L')
            ->call('simpan')
            ->assertHasErrors(['nama_lengkap' => 'required']);

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id])
            ->set('nama_lengkap', str_repeat('a', 101))
            ->set('tanggal_lahir', $tanggalLahir)
            ->set('jenis_kelamin', 'L')
            ->call('simpan')
            ->assertHasErrors(['nama_lengkap' => 'max'])
            ->assertSee('Nama lengkap anak maksimal 100 karakter.');

        $this->assertDatabaseCount('anak', 0);
    }

    public function test_tanggal_lahir_masa_depan_dan_tidak_valid_ditolak(): void
    {
        $p = $this->buatPendaftaran('draft');

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id])
            ->set('nama_lengkap', 'Rafi Ahmad')
            ->set('tanggal_lahir', today()->addDay()->toDateString())
            ->set('jenis_kelamin', 'L')
            ->call('simpan')
            ->assertHasErrors(['tanggal_lahir' => 'before_or_equal'])
            ->assertSee('Tanggal lahir tidak boleh di masa depan.');

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id])
            ->set('nama_lengkap', 'Rafi Ahmad')
            ->set('tanggal_lahir', 'bukan-tanggal')
            ->set('jenis_kelamin', 'L')
            ->call('simpan')
            ->assertHasErrors(['tanggal_lahir' => 'date']);

        $this->assertDatabaseCount('anak', 0);
    }

    public function test_jenis_kelamin_di_luar_pilihan_ditolak(): void
    {
        $p = $this->buatPendaftaran('draft');

        Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id])
            ->set('nama_lengkap', 'Rafi Ahmad')
            ->set('tanggal_lahir', today()->subMonths(18)->toDateString())
            ->set('jenis_kelamin', 'X')
            ->call('simpan')
            ->assertHasErrors(['jenis_kelamin' => 'in'])
            ->assertSee('Pilih jenis kelamin Laki-laki atau Perempuan.');

        $this->assertDatabaseCount('anak', 0);
    }

    public function test_pendaftaran_yang_sudah_punya_anak_diarahkan_ke_status_pendaftaran(): void
    {
        $p = $this->buatPendaftaran('draft');
        Anak::create([
            'pendaftaran_id' => $p->id,
            'orang_tua_id' => $this->orangTua->id,
            'nama_lengkap' => 'Naufal Hakim',
            'tanggal_lahir' => today()->subMonths(30),
            'jenis_kelamin' => 'L',
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.buat', $p))
            ->assertRedirect(route('orang-tua.pendaftaran.detail', $p));
    }

    public function test_tidak_bisa_menambah_dua_anak_pada_pendaftaran_yang_sama(): void
    {
        $p = $this->buatPendaftaran('draft');

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id]);

        // Data anak disimpan lebih dulu dari tab lain.
        Anak::create([
            'pendaftaran_id' => $p->id,
            'orang_tua_id' => $this->orangTua->id,
            'nama_lengkap' => 'Anak Pertama',
            'tanggal_lahir' => today()->subMonths(20),
            'jenis_kelamin' => 'L',
        ]);

        $halaman->set('nama_lengkap', 'Anak Kedua')
            ->set('tanggal_lahir', today()->subMonths(20)->toDateString())
            ->set('jenis_kelamin', 'P')
            ->call('simpan')
            ->assertHasErrors('nama_lengkap')
            ->assertNoRedirect();

        $this->assertDatabaseCount('anak', 1);
        $this->assertSame('Anak Pertama', $p->anak()->value('nama_lengkap'));
    }

    public function test_pendaftaran_selain_draft_tidak_bisa_ditambah_anak(): void
    {
        foreach (['menunggu_verifikasi', 'disetujui', 'ditolak'] as $status) {
            $p = $this->buatPendaftaran($status);

            $this->actingAs($this->orangTua)
                ->get(route('orang-tua.anak.buat', $p))
                ->assertNotFound();
        }
    }

    public function test_orang_tua_tidak_dapat_menambah_anak_pada_pendaftaran_orang_lain(): void
    {
        $orangTuaLain = User::factory()->create()->assignRole('orang_tua');
        $p = $this->buatPendaftaran('draft', $orangTuaLain);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.anak.buat', $p))
            ->assertNotFound();
    }

    public function test_role_lain_dan_tamu_tidak_dapat_mengakses_halaman_tambah_anak(): void
    {
        $p = $this->buatPendaftaran('draft');

        $this->get(route('orang-tua.anak.buat', $p))
            ->assertRedirect(route('login'));

        $this->actingAs($this->admin)
            ->get(route('orang-tua.anak.buat', $p))
            ->assertForbidden();

        $this->actingAs($this->pengasuh)
            ->get(route('orang-tua.anak.buat', $p))
            ->assertForbidden();
    }

    public function test_pengguna_tanpa_permission_tidak_bisa_menyimpan_data_anak(): void
    {
        $p = $this->buatPendaftaran('draft');

        $halaman = Livewire::actingAs($this->orangTua)
            ->test(AnakBuat::class, ['pendaftaran' => $p->id]);

        $this->orangTua->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $halaman->set('nama_lengkap', 'Rafi Ahmad')
            ->set('tanggal_lahir', today()->subMonths(18)->toDateString())
            ->set('jenis_kelamin', 'L')
            ->call('simpan')
            ->assertForbidden();

        $this->assertDatabaseCount('anak', 0);
    }
}
