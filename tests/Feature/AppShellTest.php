<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    private function akun(string $role, array $attrs = []): User
    {
        return User::factory()->create($attrs)->assignRole($role);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_pemilih_akun_menampilkan_akun_per_peran(): void
    {
        $admin = $this->akun('admin', ['nama' => 'Admin Uji']);
        $this->akun('pengasuh', ['nama' => 'Pengasuh Uji']);
        $this->akun('orang_tua', ['nama' => 'Ortu Uji']);
        $this->akun('pengasuh', ['nama' => 'Pengasuh Nonaktif', 'aktif' => false]);

        $this->get(route('dev.akun'))
            ->assertOk()
            ->assertSee('Admin Uji')
            ->assertSee('Pengasuh Uji')
            ->assertSee('Ortu Uji')
            ->assertDontSee('Pengasuh Nonaktif');
    }

    public function test_navbar_menampilkan_sebagai_peran_dan_footer(): void
    {
        $this->actingAs($this->akun('pengasuh', ['nama' => 'Siti Uji']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sebagai')
            ->assertSee('Pengasuh')
            ->assertSee('Siti Uji')
            ->assertSee('Tugas Besar PPL');
    }

    public function test_sidebar_admin_hanya_menu_admin(): void
    {
        $this->actingAs($this->akun('admin'))
            ->get(route('dashboard'))
            ->assertSee('Jadwal Shift')
            ->assertSee('Akun Pengguna')
            ->assertSee('Paket Layanan')
            ->assertSee('Tagihan & Pembayaran')
            ->assertDontSee('Presensi')
            ->assertDontSee('Laporan Anak');
    }

    public function test_sidebar_pengasuh_hanya_menu_pengasuh(): void
    {
        $this->actingAs($this->akun('pengasuh'))
            ->get(route('dashboard'))
            ->assertSee('Presensi')
            ->assertSee('Laporan Harian')
            ->assertSee('Penjemput Terdaftar')
            ->assertDontSee('Akun Pengguna')
            ->assertDontSee('Jadwal Shift');
    }

    public function test_sidebar_orang_tua_hanya_menu_orang_tua(): void
    {
        $this->actingAs($this->akun('orang_tua'))
            ->get(route('dashboard'))
            ->assertSee('Laporan Harian')
            ->assertSee('Perkembangan Anak')
            ->assertSee('Data Anak')
            ->assertSee('Paket Layanan')
            ->assertDontSee('Presensi')
            ->assertDontSee('Akun Pengguna');
    }

    public function test_sidebar_dikelompokkan_per_kebiasaan_kerja_tiap_peran(): void
    {
        $this->actingAs($this->akun('admin'))
            ->get(route('dashboard'))
            ->assertSeeInOrder(['Pendaftaran &amp; Keuangan', 'Operasional Harian', 'Laporan', 'Data Master', 'Pengguna'], false)
            ->assertDontSee('Catatan Anak')
            ->assertDontSee('Anak Saya');

        $this->actingAs($this->akun('pengasuh'))
            ->get(route('dashboard'))
            ->assertSeeInOrder(['Hari Ini', 'Presensi', 'Catatan Anak', 'Penjemputan', 'Jadwal &amp; Info'], false)
            ->assertDontSee('Data Master');

        $this->actingAs($this->akun('orang_tua'))
            ->get(route('dashboard'))
            ->assertSeeInOrder(['Anak Saya', 'Kabar Hari Ini', 'Pendaftaran &amp; Pembayaran', 'Penjemputan', 'Info &amp; Akun'], false)
            ->assertDontSee('Operasional Harian');
    }

    public function test_item_menu_tetap_tersorot_di_halaman_tambah(): void
    {
        // Halaman "Tambah" tidak punya item sendiri lagi; item daftarnya yang tersorot.
        $html = $this->actingAs($this->akun('admin'))
            ->get(route('admin.jadwal-shift.buat'))
            ->assertDontSee('Kelola Jadwal Shift')
            ->getContent();

        $this->assertMatchesRegularExpression(
            '#href="'.preg_quote(route('admin.jadwal-shift.index'), '#').'"\s+title="Jadwal Shift"\s+aria-current="page"#',
            $html
        );
    }

    public function test_sidebar_punya_tombol_ciutkan_menu(): void
    {
        $this->actingAs($this->akun('admin'))
            ->get(route('dashboard'))
            ->assertSee('Ciutkan menu')
            ->assertSee('collapsed', false);
    }

    public function test_ganti_akun_lewat_switcher(): void
    {
        $admin = $this->akun('admin');
        $ortu = $this->akun('orang_tua');

        $this->actingAs($admin)
            ->post(route('dev.masuk', $ortu))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($ortu);
    }

    public function test_akun_nonaktif_tidak_bisa_dipakai_masuk(): void
    {
        $nonaktif = $this->akun('pengasuh', ['aktif' => false]);

        $this->post(route('dev.masuk', $nonaktif))->assertForbidden();
        $this->assertGuest();
    }

    public function test_keluar_mengeluarkan_akun(): void
    {
        $this->actingAs($this->akun('admin'))
            ->post(route('dev.keluar'))
            ->assertRedirect(route('dev.akun'));

        $this->assertGuest();
    }
}
