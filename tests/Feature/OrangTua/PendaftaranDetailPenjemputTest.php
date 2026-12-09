<?php

namespace Tests\Feature\OrangTua;

use App\Livewire\OrangTua\PendaftaranDetail;
use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PendaftaranDetailPenjemputTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;

    private PaketLayanan $paket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day',
            'deskripsi' => 'Senin sampai Jumat.',
            'harga' => 2500000,
            'aktif' => true,
        ]);
    }

    private function buatPendaftaran(string $status = 'draft', bool $denganAnak = true, bool $denganKesehatan = false): Pendaftaran
    {
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => $status,
        ]);

        if ($denganAnak) {
            $anak = Anak::create([
                'pendaftaran_id' => $pendaftaran->id,
                'orang_tua_id' => $this->orangTua->id,
                'nama_lengkap' => 'Nadia Pratama',
                'tanggal_lahir' => '2022-05-10',
                'jenis_kelamin' => 'P',
                'status' => 'aktif',
            ]);

            if ($denganKesehatan) {
                CatatanKesehatan::create([
                    'anak_id' => $anak->id,
                    'riwayat_medis' => 'Tidak ada',
                    'alergi' => 'Tidak ada',
                    'pantangan_makanan' => 'Tidak ada',
                ]);
            }
        }

        return $pendaftaran->fresh(['anak', 'anak.catatanKesehatan']);
    }

    public function test_tombol_tambah_penjemput_membuka_modal_tanpa_redirect(): void
    {
        $pendaftaran = $this->buatPendaftaran('draft', true, true);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pendaftaran->id])
            ->assertSeeHtml('wire:click="bukaModalPenjemput"')
            ->assertDontSeeHtml('href="'.route('orang-tua.penjemput.index').'"')
            ->call('bukaModalPenjemput')
            ->assertSet('modalPenjemputTerbuka', true)
            ->assertNoRedirect()
            ->assertSee('Tambah penjemput')
            ->assertSee('Nadia Pratama');
    }

    public function test_simpan_penjemput_dari_detail_pendaftaran_menyimpan_data_dan_mengajukan_pendaftaran(): void
    {
        Storage::fake('local');
        $pendaftaran = $this->buatPendaftaran('draft', true, true);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pendaftaran->id])
            ->call('bukaModalPenjemput')
            ->set('penjemput_nama_lengkap', 'Rina Santoso')
            ->set('penjemput_hubungan', 'Bibi')
            ->set('penjemput_no_hp', '081299998888')
            ->set('penjemput_foto_identitas', UploadedFile::fake()->image('ktp.png'))
            ->call('simpanPenjemput')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('modalPenjemputTerbuka', false);

        $penjemput = PenjemputTerdaftar::where('anak_id', $pendaftaran->anak->id)->first();
        $this->assertNotNull($penjemput);
        $this->assertSame('Rina Santoso', $penjemput->nama_lengkap);
        $this->assertSame('Bibi', $penjemput->hubungan);
        $this->assertSame('081299998888', $penjemput->no_hp);
        $this->assertTrue($penjemput->aktif);
        Storage::disk('local')->assertExists($penjemput->path_foto_identitas);

        $this->assertSame('menunggu_verifikasi', $pendaftaran->fresh()->status);
    }

    public function test_simpan_penjemput_saat_kesehatan_belum_diisi_tetap_draft_dan_penjemput_lengkap(): void
    {
        Storage::fake('local');
        $pendaftaran = $this->buatPendaftaran('draft', true, false);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pendaftaran->id])
            ->call('bukaModalPenjemput')
            ->set('penjemput_nama_lengkap', 'Budi Santoso')
            ->set('penjemput_hubungan', 'Kakek')
            ->set('penjemput_no_hp', '081234567890')
            ->set('penjemput_foto_identitas', UploadedFile::fake()->image('ktp.jpg'))
            ->call('simpanPenjemput')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('modalPenjemputTerbuka', false);

        $pendaftaran->refresh();
        $this->assertSame('draft', $pendaftaran->status);
        $this->assertTrue($pendaftaran->kelengkapan()['penjemput']['lengkap']);
    }

    public function test_validasi_form_penjemput_menolak_input_kosong_dan_file_tidak_valid(): void
    {
        Storage::fake('local');
        $pendaftaran = $this->buatPendaftaran('draft', true, false);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pendaftaran->id])
            ->call('bukaModalPenjemput')
            ->call('simpanPenjemput')
            ->assertHasErrors([
                'penjemput_nama_lengkap',
                'penjemput_hubungan',
                'penjemput_no_hp',
                'penjemput_foto_identitas',
            ])
            ->set('penjemput_nama_lengkap', 'Budi')
            ->set('penjemput_hubungan', 'Kakek')
            ->set('penjemput_no_hp', '081234567890')
            ->set('penjemput_foto_identitas', UploadedFile::fake()->create('dok.pdf', 100, 'application/pdf'))
            ->call('simpanPenjemput')
            ->assertHasErrors(['penjemput_foto_identitas'])
            ->set('penjemput_foto_identitas', UploadedFile::fake()->image('besar.png')->size(3000))
            ->call('simpanPenjemput')
            ->assertHasErrors(['penjemput_foto_identitas']);

        $this->assertSame([], Storage::disk('local')->files('penjemput-identitas'));
        $this->assertDatabaseCount('penjemput_terdaftar', 0);
    }

    public function test_tutup_modal_membersihkan_field_dan_error_validasi(): void
    {
        $pendaftaran = $this->buatPendaftaran('draft', true, false);

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pendaftaran->id])
            ->call('bukaModalPenjemput')
            ->set('penjemput_nama_lengkap', 'Sementara')
            ->call('simpanPenjemput')
            ->assertHasErrors(['penjemput_hubungan'])
            ->call('tutupModalPenjemput')
            ->assertSet('modalPenjemputTerbuka', false)
            ->assertSet('penjemput_nama_lengkap', '')
            ->assertHasNoErrors();
    }

    public function test_tidak_dapat_buka_atau_simpan_penjemput_tanpa_izin_atau_bukan_draft_atau_tanpa_anak(): void
    {
        $tanpaIzin = User::factory()->create();
        $tanpaIzin->givePermissionTo('kelola pendaftaran sendiri');
        $pTanpaIzin = Pendaftaran::create([
            'orang_tua_id' => $tanpaIzin->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'draft',
        ]);
        Anak::create([
            'pendaftaran_id' => $pTanpaIzin->id,
            'orang_tua_id' => $tanpaIzin->id,
            'nama_lengkap' => 'Raka',
            'tanggal_lahir' => '2022-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        Livewire::actingAs($tanpaIzin)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pTanpaIzin->id])
            ->call('bukaModalPenjemput')
            ->assertForbidden();

        Livewire::actingAs($tanpaIzin)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pTanpaIzin->id])
            ->call('simpanPenjemput')
            ->assertForbidden();

        $pTanpaAnak = $this->buatPendaftaran('draft', false, false);
        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pTanpaAnak->id])
            ->call('bukaModalPenjemput')
            ->assertNotFound();

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pTanpaAnak->id])
            ->call('simpanPenjemput')
            ->assertNotFound();

        $pMenunggu = $this->buatPendaftaran('menunggu_verifikasi', true, true);
        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pMenunggu->id])
            ->call('bukaModalPenjemput')
            ->assertNotFound();

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pMenunggu->id])
            ->call('simpanPenjemput')
            ->assertNotFound();
    }
}
