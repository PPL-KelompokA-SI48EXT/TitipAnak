<?php

namespace Tests\Feature;

use App\Livewire\Admin\PembayaranMasuk as AdminPembayaranMasuk;
use App\Livewire\OrangTua\PendaftaranDetail;
use App\Livewire\OrangTua\TagihanIndex as OrangTuaTagihanIndex;
use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class TagihanOtomatisTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $orangTua;

    private KelompokUsia $batita;

    private PaketLayanan $paket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');
        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->batita = KelompokUsia::create([
            'nama' => 'Batita',
            'usia_min_bulan' => 12,
            'usia_maks_bulan' => 23,
            'kapasitas' => 10,
        ]);
        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day Batita',
            'kelompok_usia_id' => $this->batita->id,
            'deskripsi' => 'Layanan harian penuh 30 hari.',
            'harga' => 2500000,
            'durasi_hari' => 30,
            'aktif' => true,
        ]);
    }

    private function buatPendaftaranLengkap(): Pendaftaran
    {
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'draft',
        ]);

        $anak = Anak::create([
            'pendaftaran_id' => $pendaftaran->id,
            'orang_tua_id' => $this->orangTua->id,
            'nama_lengkap' => 'Nadia Pratama',
            'tanggal_lahir' => now()->subMonths(18)->toDateString(),
            'jenis_kelamin' => 'P',
            'status' => 'nonaktif',
        ]);

        CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Sehat',
            'alergi' => 'Tidak ada',
            'pantangan_makanan' => 'Tidak ada',
        ]);

        PenjemputTerdaftar::create([
            'anak_id' => $anak->id,
            'nama_lengkap' => 'Budi Santoso',
            'hubungan' => 'Ayah',
            'no_hp' => '081234567890',
            'aktif' => true,
        ]);

        return $pendaftaran->fresh(['anak', 'paketLayanan']);
    }

    public function test_tagihan_terbit_otomatis_saat_pendaftaran_lengkap_dan_diajukan(): void
    {
        $pendaftaran = $this->buatPendaftaranLengkap();

        $this->assertSame('menunggu_verifikasi', $pendaftaran->status);
        $this->assertDatabaseHas('tagihan', [
            'pendaftaran_id' => $pendaftaran->id,
            'jumlah' => '2500000.00',
            'status' => 'belum_lunas',
            'jenis' => 'awal',
        ]);
        $this->assertSame(1, Tagihan::where('pendaftaran_id', $pendaftaran->id)->count());
    }

    public function test_halaman_tagihan_dan_detail_pendaftaran_menampilkan_info_rekening_pembayaran(): void
    {
        $pendaftaran = $this->buatPendaftaranLengkap();
        $tagihan = Tagihan::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();

        $rekening = config('titipanak.rekening_pembayaran');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.tagihan.index'))
            ->assertOk()
            ->assertSee($rekening['bank'])
            ->assertSee($rekening['nomor'])
            ->assertSee($rekening['atas_nama'])
            ->assertSee($tagihan->nomor_tagihan);

        Livewire::actingAs($this->orangTua)
            ->test(OrangTuaTagihanIndex::class)
            ->call('bukaFormUpload', $tagihan->id)
            ->assertSee($rekening['bank'])
            ->assertSee($rekening['nomor'])
            ->assertSee('Rp 2.500.000,00');

        Livewire::actingAs($this->orangTua)
            ->test(PendaftaranDetail::class, ['pendaftaran' => $pendaftaran->id])
            ->assertSee($rekening['bank'])
            ->assertSee($rekening['nomor'])
            ->assertSee('Bayar tagihan sekarang');
    }

    public function test_verifikasi_pembayaran_otomatis_menyetujui_pendaftaran_mengaktifkan_anak_dan_mengisi_masa_berlaku(): void
    {
        $pendaftaran = $this->buatPendaftaranLengkap();
        $tagihan = Tagihan::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();

        $pembayaranId = DB::table('pembayaran')->insertGetId([
            'tagihan_id' => $tagihan->id,
            'diajukan_oleh_id' => $this->orangTua->id,
            'path_bukti' => 'pembayaran-bukti/tf.png',
            'jumlah' => $tagihan->jumlah,
            'status' => 'menunggu',
            'diajukan_pada' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Livewire::actingAs($this->admin)
            ->test(AdminPembayaranMasuk::class)
            ->call('bukaKonfirmasiVerifikasi', $pembayaranId)
            ->call('verifikasiPembayaran')
            ->assertHasNoErrors();

        $tagihan->refresh();
        $pendaftaran->refresh();
        $anak = $pendaftaran->anak()->first();

        $this->assertSame('lunas', $tagihan->status);
        $this->assertSame(today()->toDateString(), $tagihan->berlaku_mulai?->toDateString());
        $this->assertSame(today()->addDays(29)->toDateString(), $tagihan->berlaku_sampai?->toDateString());

        $this->assertSame('disetujui', $pendaftaran->status);
        $this->assertSame($this->admin->id, $pendaftaran->diverifikasi_oleh_id);
        $this->assertNotNull($pendaftaran->diverifikasi_pada);

        $this->assertSame('aktif', $anak->status);
        $this->assertSame($this->batita->id, $anak->kelompok_usia_id);
    }

    public function test_tagihan_perpanjangan_otomatis_terbit_saat_masa_berlaku_habis(): void
    {
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'disetujui',
            'diajukan_pada' => now()->subDays(40),
            'diverifikasi_oleh_id' => $this->admin->id,
            'diverifikasi_pada' => now()->subDays(39),
        ]);

        Tagihan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'nomor_tagihan' => 'TGH-OLD-0001',
            'jumlah' => $this->paket->harga,
            'status' => 'lunas',
            'jenis' => 'awal',
            'diterbitkan_pada' => now()->subDays(35),
            'jatuh_tempo' => today()->subDays(25),
            'lunas_pada' => now()->subDays(34),
            'berlaku_mulai' => today()->subDays(34),
            'berlaku_sampai' => today()->subDays(5),
        ]);

        // Membuka halaman tagihan memicu penerbitan perpanjangan otomatis 1 kali saja.
        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.tagihan.index'))
            ->assertOk()
            ->assertSee('Perpanjangan')
            ->assertSee('Belum Lunas');

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.tagihan.index'))
            ->assertOk();

        $perpanjangan = Tagihan::where('pendaftaran_id', $pendaftaran->id)
            ->where('jenis', 'perpanjangan')
            ->get();

        $this->assertCount(1, $perpanjangan);
        $this->assertSame('belum_lunas', $perpanjangan->first()->status);
        $this->assertSame('2500000.00', (string) $perpanjangan->first()->jumlah);
    }

    public function test_command_perpanjangan_otomatis_berhasil_dijalankan(): void
    {
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'disetujui',
        ]);

        Tagihan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'nomor_tagihan' => 'TGH-CMD-0001',
            'jumlah' => $this->paket->harga,
            'status' => 'lunas',
            'jenis' => 'awal',
            'diterbitkan_pada' => now()->subDays(40),
            'jatuh_tempo' => today()->subDays(30),
            'lunas_pada' => now()->subDays(39),
            'berlaku_mulai' => today()->subDays(39),
            'berlaku_sampai' => today()->subDay(),
        ]);

        $this->artisan('tagihan:perpanjang-otomatis')
            ->assertSuccessful();

        $this->assertDatabaseHas('tagihan', [
            'pendaftaran_id' => $pendaftaran->id,
            'jenis' => 'perpanjangan',
            'status' => 'belum_lunas',
        ]);
    }
}
