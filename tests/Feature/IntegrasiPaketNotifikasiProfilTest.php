<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\OrangTua\PendaftaranBuat;
use App\Models\Anak;
use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class IntegrasiPaketNotifikasiProfilTest extends TestCase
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

        $this->admin = User::factory()->create(['nama' => 'Admin Utama'])->assignRole('admin');
        $this->orangTua = User::factory()->create(['nama' => 'Ibu Rina', 'email' => 'rina@example.com'])->assignRole('orang_tua');
        $this->batita = KelompokUsia::create([
            'nama' => 'Batita',
            'usia_min_bulan' => 12,
            'usia_maks_bulan' => 23,
            'kapasitas' => 12,
        ]);
        $this->paket = PaketLayanan::create([
            'nama' => 'Full Day Batita',
            'kelompok_usia_id' => $this->batita->id,
            'deskripsi' => 'Layanan harian penuh.',
            'harga' => 2500000,
            'durasi_hari' => 30,
            'aktif' => true,
        ]);
    }

    public function test_poin_1_paket_terpilih_dari_landing_terbawa_melewati_register_ke_pendaftaran(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('register', ['paket' => $this->paket->id]).'"', false);

        Livewire::withQueryParams(['paket' => (string) $this->paket->id])
            ->test(Register::class)
            ->set('nama', 'Bapak Andi')
            ->set('email', 'andi@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('no_hp', '081234567890')
            ->set('alamat', 'Jl. Merdeka No. 1')
            ->set('pekerjaan', 'Karyawan')
            ->set('kontak_darurat', 'Ibu Siti - 081299998888')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.pendaftaran.buat', ['paket' => $this->paket->id]));

        $userBaru = User::where('email', 'andi@example.com')->firstOrFail();

        Livewire::actingAs($userBaru)
            ->withQueryParams(['paket' => (string) $this->paket->id])
            ->test(PendaftaranBuat::class)
            ->assertSet('paket_layanan_id', (string) $this->paket->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertNull(session('paket_pilihan_id'));
        $this->assertDatabaseHas('pendaftaran', [
            'orang_tua_id' => $userBaru->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'draft',
        ]);
    }

    public function test_poin_1_paket_terpilih_terbawa_melewati_login_orang_tua(): void
    {
        Livewire::withQueryParams(['paket' => (string) $this->paket->id])
            ->test(Login::class)
            ->set('email', 'rina@example.com')
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('orang-tua.pendaftaran.buat', ['paket' => $this->paket->id]));
    }

    public function test_poin_8_notifikasi_pembayaran_tampil_di_dashboard_admin_dan_orang_tua(): void
    {
        $pendaftaran = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'menunggu_verifikasi',
            'diajukan_pada' => now(),
        ]);

        $tagihan = Tagihan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'nomor_tagihan' => 'TGH-NTF-0001',
            'jumlah' => 2500000,
            'status' => 'belum_lunas',
            'jenis' => 'awal',
            'diterbitkan_pada' => now(),
            'jatuh_tempo' => today()->addDays(10),
        ]);

        // Sebelum unggah bukti, dashboard ortu mengarahkan langsung ke pembayaran.
        $this->actingAs($this->orangTua)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Selesaikan pembayaran pendaftaran Anda')
            ->assertSee(route('orang-tua.tagihan.index'), false);

        // Setelah ortu unggah bukti bayar, Admin melihat notifikasi pembayaran masuk.
        $pembayaranId = DB::table('pembayaran')->insertGetId([
            'tagihan_id' => $tagihan->id,
            'diajukan_oleh_id' => $this->orangTua->id,
            'path_bukti' => 'pembayaran-bukti/tf.png',
            'jumlah' => 2500000,
            'status' => 'menunggu',
            'diajukan_pada' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi Pendaftaran & Pembayaran Masuk')
            ->assertSee('Ibu Rina')
            ->assertSee('TGH-NTF-0001')
            ->assertSee('Full Day Batita');

        // Setelah Admin memverifikasi, Orang Tua melihat notifikasi verifikasi (Lunas).
        DB::table('pembayaran')->where('id', $pembayaranId)->update([
            'status' => 'terverifikasi',
            'diverifikasi_oleh_id' => $this->admin->id,
            'diverifikasi_pada' => now(),
        ]);
        $tagihan->update([
            'status' => 'lunas',
            'lunas_pada' => now(),
            'berlaku_mulai' => today(),
            'berlaku_sampai' => today()->addDays(29),
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('TGH-NTF-0001')
            ->assertSee('telah diverifikasi (Lunas)');
    }

    public function test_poin_11_profil_orang_tua_menampilkan_paket_aktif_sisa_hari_dan_status_expired(): void
    {
        $pAktif = Pendaftaran::create([
            'orang_tua_id' => $this->orangTua->id,
            'paket_layanan_id' => $this->paket->id,
            'status' => 'disetujui',
        ]);
        Anak::create([
            'pendaftaran_id' => $pAktif->id,
            'orang_tua_id' => $this->orangTua->id,
            'nama_lengkap' => 'Nadia Aktif',
            'tanggal_lahir' => '2024-01-01',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
        ]);
        Tagihan::create([
            'pendaftaran_id' => $pAktif->id,
            'nomor_tagihan' => 'TGH-PRF-0001',
            'jumlah' => 2500000,
            'status' => 'lunas',
            'jenis' => 'awal',
            'diterbitkan_pada' => now()->subDays(10),
            'jatuh_tempo' => today(),
            'lunas_pada' => now()->subDays(10),
            'berlaku_mulai' => today()->subDays(10),
            'berlaku_sampai' => today()->addDays(20),
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.profil'))
            ->assertOk()
            ->assertSee('Paket Layanan & Masa Langganan')
            ->assertSee('Full Day Batita')
            ->assertSee('Batita')
            ->assertSee('Nadia Aktif')
            ->assertSee('Sisa langganan Anda 20 hari lagi');

        // Sekarang ubah masa berlaku menjadi sudah lewat (expired).
        Tagihan::where('nomor_tagihan', 'TGH-PRF-0001')->update([
            'berlaku_sampai' => today()->subDays(2)->toDateString(),
        ]);

        $this->actingAs($this->orangTua)
            ->get(route('orang-tua.profil'))
            ->assertOk()
            ->assertSee('Langganan berakhir (expired)')
            ->assertSee('Perpanjang sekarang');
    }
}
