<?php

namespace Tests\Browser;

use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TagihanPembayaranDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    private User $admin;

    private User $orangTua;

    private KelompokUsia $batita;

    private PaketLayanan $paket;

    private ?string $tempBuktiPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['nama' => 'Admin Dusk'])->assignRole('admin');
        $this->orangTua = User::factory()->create(['nama' => 'Ibu Nadia Dusk'])->assignRole('orang_tua');
        $this->batita = KelompokUsia::create([
            'nama' => 'Batita',
            'usia_min_bulan' => 12,
            'usia_maks_bulan' => 23,
            'kapasitas' => 10,
        ]);
        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day Batita',
            'kelompok_usia_id' => $this->batita->id,
            'deskripsi' => 'Layanan harian penuh.',
            'harga' => 2500000,
            'durasi_hari' => 30,
            'aktif' => true,
        ]);

        $this->tempBuktiPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dusk-bukti-'.uniqid().'.png';
        file_put_contents(
            $this->tempBuktiPath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
    }

    protected function tearDown(): void
    {
        if ($this->tempBuktiPath && file_exists($this->tempBuktiPath)) {
            @unlink($this->tempBuktiPath);
        }

        parent::tearDown();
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

        return $pendaftaran->fresh(['anak']);
    }

    public function test_alur_tagihan_otomatis_unggah_bukti_dan_verifikasi_admin(): void
    {
        $pendaftaran = $this->buatPendaftaranLengkap();
        $tagihan = Tagihan::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $rekening = config('titipanak.rekening_pembayaran');

        $this->browse(function (Browser $browser) use ($tagihan, $rekening) {
            // 1. Orang tua melihat tagihan otomatis & mengunggah bukti transfer.
            $browser->loginAs($this->orangTua)
                ->visit('/orang-tua/tagihan')
                ->assertSee($rekening['bank'])
                ->assertSee($rekening['nomor'])
                ->assertSee($tagihan->nomor_tagihan)
                ->assertSee('Belum Lunas')
                ->click("#unggah-bukti-{$tagihan->id}")
                ->waitFor('#buktiPembayaran')
                ->assertSee($rekening['nomor'])
                ->attach('#buktiPembayaran', $this->tempBuktiPath)
                ->pause(1500)
                ->click('form[wire\\:submit="unggahBukti"] button[type="submit"]')
                ->waitForText('Bukti pembayaran berhasil diunggah.', 10)
                ->assertSee('Menunggu verifikasi');

            $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();

            // 2. Admin mencari tagihan, memfilter pembayaran, melihat bukti, lalu memverifikasi.
            $browser->loginAs($this->admin)
                ->visit('/admin/tagihan')
                ->assertSee($tagihan->nomor_tagihan)
                ->select('#filter-pembayaran', 'menunggu')
                ->waitFor("#lihat-bukti-{$pembayaran->id}")
                ->click("#lihat-bukti-{$pembayaran->id}")
                ->waitForText('Verifikasi pembayaran')
                ->press('Verifikasi pembayaran')
                ->waitFor('#verifyingCatatan')
                ->type('#verifyingCatatan', 'Sesuai mutasi rekening')
                ->press('Ya, verifikasi & lunaskan')
                ->waitForText('Pembayaran berhasil diverifikasi. Status tagihan otomatis menjadi Lunas.')
                ->assertSee('Terverifikasi');
        });

        $this->assertSame('lunas', $tagihan->fresh()->status);
        $this->assertSame('disetujui', $pendaftaran->fresh()->status);
        $this->assertSame('aktif', $pendaftaran->anak->fresh()->status);
    }

    public function test_admin_terbitkan_ubah_dan_hapus_tagihan_manual(): void
    {
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'disetujui',
            'diajukan_pada' => now(),
            'diverifikasi_oleh_id' => $this->admin->id,
            'diverifikasi_pada' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($pendaftaran) {
            $browser->loginAs($this->admin)
                ->visit('/admin/tagihan')
                ->click("#terbitkan-tagihan-{$pendaftaran->id}")
                ->waitForText('Terbitkan tagihan?')
                ->press('Ya, terbitkan')
                ->waitForText('Tagihan berhasil diterbitkan.');

            $tagihan = Tagihan::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();

            $browser->click("#ubah-tagihan-{$tagihan->id}")
                ->waitFor('#editJumlah')
                ->clear('#editJumlah')
                ->type('#editJumlah', '2650000')
                ->press('Simpan perubahan')
                ->waitForText('Nominal tagihan berhasil diperbarui.')
                ->assertSee('Rp 2.650.000,00')
                ->click("#hapus-tagihan-{$tagihan->id}")
                ->waitForText('Hapus tagihan?')
                ->press('Ya, hapus')
                ->waitForText('Tagihan berhasil dihapus.')
                ->assertDontSee($tagihan->nomor_tagihan);
        });
    }
}
