<?php

namespace Tests\Browser;

use App\Models\Anak;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PenjemputDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    private User $orangTua;

    private PaketLayanan $paket;

    private ?string $tempImagePath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->orangTua = User::factory()->create()->assignRole('orang_tua');
        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day',
            'deskripsi' => 'Senin sampai Jumat.',
            'harga' => 2500000,
            'durasi_hari' => 30,
            'aktif' => true,
        ]);

        $this->tempImagePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dusk-ktp-'.uniqid().'.png';
        file_put_contents(
            $this->tempImagePath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
    }

    protected function tearDown(): void
    {
        if ($this->tempImagePath && file_exists($this->tempImagePath)) {
            @unlink($this->tempImagePath);
        }

        parent::tearDown();
    }

    private function buatPendaftaranDenganAnak(string $status = 'disetujui'): array
    {
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => $status,
        ]);

        $anak = Anak::create([
            'pendaftaran_id' => $pendaftaran->id,
            'orang_tua_id' => $this->orangTua->id,
            'nama_lengkap' => 'Nadia Pratama',
            'tanggal_lahir' => '2023-05-10',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
        ]);

        return [$pendaftaran, $anak];
    }

    public function test_orang_tua_crud_penjemput_terdaftar(): void
    {
        [, $anak] = $this->buatPendaftaranDenganAnak('disetujui');

        $this->browse(function (Browser $browser) use ($anak) {
            $browser->loginAs($this->orangTua)
                ->visit('/orang-tua/penjemput')
                ->assertSee('Penjemput Anak')
                ->press('+ Tambah Penjemput')
                ->waitFor('#anak_id')
                ->select('#anak_id', (string) $anak->id)
                ->type('#nama_lengkap', 'Budi Santoso')
                ->type('#hubungan', 'Kakek')
                ->type('#no_hp', '081234567890')
                ->attach('#foto_identitas', $this->tempImagePath)
                ->pause(1500)
                ->press('Simpan penjemput')
                ->waitForText('Penjemput berhasil ditambahkan.', 10)
                ->assertSee('Budi Santoso')
                ->assertSee('Kakek');

            $penjemput = PenjemputTerdaftar::where('nama_lengkap', 'Budi Santoso')->firstOrFail();

            $browser->press('Ubah')
                ->waitFor('#nama_lengkap')
                ->clear('#nama_lengkap')
                ->type('#nama_lengkap', 'Budi Diperbarui')
                ->clear('#hubungan')
                ->type('#hubungan', 'Paman')
                ->press('Simpan perubahan')
                ->waitForText('Penjemput berhasil diperbarui.')
                ->assertSee('Budi Diperbarui')
                ->assertSee('Paman')
                ->click("#hapus-penjemput-{$penjemput->id}")
                ->waitForText('Nonaktifkan penjemput?')
                ->press('Ya, nonaktifkan')
                ->waitForText('Penjemput berhasil dinonaktifkan.')
                ->assertDontSee('Budi Diperbarui');
        });
    }

    public function test_orang_tua_tambah_penjemput_langsung_di_halaman_detail_pendaftaran(): void
    {
        [$pendaftaran] = $this->buatPendaftaranDenganAnak('draft');

        $this->browse(function (Browser $browser) use ($pendaftaran) {
            $path = "/orang-tua/pendaftaran/{$pendaftaran->id}";

            $browser->loginAs($this->orangTua)
                ->visit($path)
                ->assertSee('Kelengkapan data')
                ->press('Tambah penjemput')
                ->waitFor('#penjemput_nama_lengkap')
                ->assertPathIs($path)
                ->type('#penjemput_nama_lengkap', 'Rina Santoso')
                ->type('#penjemput_hubungan', 'Bibi')
                ->type('#penjemput_no_hp', '081299998888')
                ->attach('#penjemput_foto_identitas', $this->tempImagePath)
                ->pause(1500)
                ->press('Simpan penjemput')
                ->waitForText('Penjemput berhasil ditambahkan.', 10)
                ->assertPathIs($path)
                ->assertSee('2 dari 3 lengkap');
        });
    }
}
