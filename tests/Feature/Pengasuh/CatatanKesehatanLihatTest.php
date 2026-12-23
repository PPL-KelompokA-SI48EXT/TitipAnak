<?php

namespace Tests\Feature\Pengasuh;

use App\Livewire\Pengasuh\CatatanKesehatanDetail;
use App\Livewire\Pengasuh\CatatanKesehatanIndex;
use App\Models\CatatanKesehatan;
use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\MembuatAnak;
use Tests\TestCase;

class CatatanKesehatanLihatTest extends TestCase
{
    use MembuatAnak, RefreshDatabase;

    private User $pengasuh;

    private KelompokUsia $kelompok;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $this->pengasuh = User::factory()->create()->assignRole('pengasuh');
        $this->kelompok = KelompokUsia::create([
            'nama' => 'Batita', 'usia_min_bulan' => 12, 'usia_maks_bulan' => 23, 'kapasitas' => 12,
        ]);
        $this->shift($this->pengasuh, $this->kelompok);
    }

    private function shift(User $pengasuh, KelompokUsia $kelompok): JadwalShift
    {
        return JadwalShift::create([
            'pengasuh_id' => $pengasuh->id,
            'kelompok_usia_id' => $kelompok->id,
            'hari' => today()->dayOfWeekIso,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '15:00:00',
        ]);
    }

    public function test_daftar_menampilkan_anak_yang_diasuh_hari_ini_dan_informasi_kritis(): void
    {
        $anak = $this->buatAnak('Aisyah Putri', $this->kelompok);
        CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Asma ringan',
            'alergi' => 'Alergi susu sapi',
            'pantangan_makanan' => 'Keju dan mentega',
            'catatan' => 'Sediakan inhaler',
        ]);

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.index'))
            ->assertOk()
            ->assertSee('Aisyah Putri')
            ->assertSee('Alergi susu sapi')
            ->assertSee('Keju dan mentega')
            ->assertSeeHtml('href="'.route('pengasuh.catatan-kesehatan.detail', $anak).'"')
            ->assertDontSee('Ubah catatan')
            ->assertDontSee('Hapus catatan');
    }

    public function test_detail_menampilkan_semua_kolom_dan_tidak_menyediakan_aksi_ubah(): void
    {
        $anak = $this->buatAnak('Aisyah Putri', $this->kelompok);
        CatatanKesehatan::create([
            'anak_id' => $anak->id,
            'riwayat_medis' => 'Asma ringan',
            'alergi' => 'Alergi susu sapi',
            'pantangan_makanan' => 'Keju dan mentega',
            'catatan' => 'Sediakan inhaler',
        ]);

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.detail', $anak))
            ->assertOk()
            ->assertSee('Aisyah Putri')
            ->assertSee('Batita')
            ->assertSee('Asma ringan')
            ->assertSee('Alergi susu sapi')
            ->assertSee('Keju dan mentega')
            ->assertSee('Sediakan inhaler')
            ->assertSee('Terakhir diperbarui')
            ->assertSeeHtml('href="'.route('pengasuh.catatan-kesehatan.index').'"')
            ->assertDontSee('Ubah catatan')
            ->assertDontSee('Hapus catatan')
            ->assertDontSee('Isi catatan');
    }

    public function test_catatan_belum_diisi_dibedakan_dari_tanpa_kondisi_khusus(): void
    {
        $belumDiisi = $this->buatAnak('Alya Belum', $this->kelompok);
        $tanpaKondisi = $this->buatAnak('Bima Sehat', $this->kelompok);
        CatatanKesehatan::create(['anak_id' => $tanpaKondisi->id]);

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.index'))
            ->assertSee('Catatan kesehatan belum diisi.')
            ->assertSee('Tidak ada kondisi khusus yang dicatat.');

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.detail', $belumDiisi))
            ->assertSee('Catatan kesehatan belum diisi.')
            ->assertDontSee('Tidak ada kondisi khusus yang dicatat.');

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.detail', $tanpaKondisi))
            ->assertSee('Tidak ada kondisi khusus yang dicatat.')
            ->assertSee('Tidak ada alergi tercatat.');
    }

    public function test_anak_di_luar_shift_dan_anak_nonaktif_tidak_terlihat_serta_detailnya_404(): void
    {
        $kelompokLain = KelompokUsia::create([
            'nama' => 'Balita', 'usia_min_bulan' => 36, 'usia_maks_bulan' => 47, 'kapasitas' => 12,
        ]);
        $milikPengasuhLain = $this->buatAnak('Rahasia Lain', $kelompokLain);
        $nonaktif = $this->buatAnak('Rahasia Nonaktif', $this->kelompok, 'nonaktif');
        $menunggu = $this->buatAnak('Rahasia Menunggu', $this->kelompok, 'menunggu');
        $dihapus = $this->buatAnak('Rahasia Hapus', $this->kelompok);
        $dihapus->delete();

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.index'))
            ->assertDontSee('Rahasia Lain')
            ->assertDontSee('Rahasia Nonaktif')
            ->assertDontSee('Rahasia Menunggu')
            ->assertDontSee('Rahasia Hapus');

        foreach ([$milikPengasuhLain, $nonaktif, $menunggu, $dihapus] as $anak) {
            $this->actingAs($this->pengasuh)
                ->get(route('pengasuh.catatan-kesehatan.detail', $anak))
                ->assertNotFound();
        }
    }

    public function test_shift_dicabut_setelah_detail_dibuka_menutup_akses_saat_livewire_refresh(): void
    {
        $anak = $this->buatAnak('Aisyah Putri', $this->kelompok);
        CatatanKesehatan::create(['anak_id' => $anak->id, 'alergi' => 'Alergi telur']);

        $halaman = Livewire::actingAs($this->pengasuh)
            ->test(CatatanKesehatanDetail::class, ['anak' => $anak->id])
            ->assertSee('Alergi telur');

        JadwalShift::query()->delete();

        $halaman->call('$refresh')->assertNotFound();
    }

    public function test_pengasuh_pengganti_melihat_catatan_dan_pengasuh_rutin_kehilangan_akses_hari_ini(): void
    {
        $anak = $this->buatAnak('Aisyah Putri', $this->kelompok);
        CatatanKesehatan::create(['anak_id' => $anak->id, 'alergi' => 'Alergi telur']);
        $pengganti = User::factory()->create()->assignRole('pengasuh');
        $shift = JadwalShift::query()->firstOrFail();
        $shift->pengganti()->create([
            'tanggal' => today()->toDateString(),
            'pengasuh_id' => $pengganti->id,
        ]);

        $this->actingAs($pengganti)
            ->get(route('pengasuh.catatan-kesehatan.index'))
            ->assertSee('Aisyah Putri');
        $this->actingAs($pengganti)
            ->get(route('pengasuh.catatan-kesehatan.detail', $anak))
            ->assertOk()
            ->assertSee('Alergi telur');

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.index'))
            ->assertDontSee('Aisyah Putri');
        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.detail', $anak))
            ->assertNotFound();
    }

    public function test_pencarian_nama_hanya_di_antara_anak_asuhan(): void
    {
        $kelompokLain = KelompokUsia::create([
            'nama' => 'Balita', 'usia_min_bulan' => 36, 'usia_maks_bulan' => 47, 'kapasitas' => 12,
        ]);
        $this->buatAnak('Aisyah Putri', $this->kelompok);
        $this->buatAnak('Bima Satria', $this->kelompok);
        $this->buatAnak('Aisyah Lain', $kelompokLain);

        Livewire::actingAs($this->pengasuh)
            ->test(CatatanKesehatanIndex::class)
            ->set('q', 'aisyah')
            ->assertSee('Aisyah Putri')
            ->assertDontSee('Bima Satria')
            ->assertDontSee('Aisyah Lain')
            ->set('q', 'Tidak Ada')
            ->assertSee('namanya cocok dengan pencarian')
            ->set('q', '')
            ->assertSee('Bima Satria');
    }

    public function test_tanpa_shift_daftar_kosong(): void
    {
        JadwalShift::query()->delete();
        $this->buatAnak('Aisyah Putri', $this->kelompok);

        $this->actingAs($this->pengasuh)
            ->get(route('pengasuh.catatan-kesehatan.index'))
            ->assertOk()
            ->assertSee('Tidak ada anak aktif dalam kelompok shift Anda hari ini.')
            ->assertDontSee('Aisyah Putri');
    }

    public function test_tamu_dan_peran_lain_ditolak_di_rute_dan_komponen(): void
    {
        $anak = $this->buatAnak('Aisyah Putri', $this->kelompok);
        $index = route('pengasuh.catatan-kesehatan.index');
        $detail = route('pengasuh.catatan-kesehatan.detail', $anak);

        $this->get($index)->assertRedirect(route('login'));
        $this->get($detail)->assertRedirect(route('login'));

        foreach (['admin', 'orang_tua'] as $peran) {
            $pengguna = User::factory()->create()->assignRole($peran);
            $this->actingAs($pengguna)->get($index)->assertForbidden();
            $this->actingAs($pengguna)->get($detail)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CatatanKesehatanIndex::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CatatanKesehatanDetail::class, ['anak' => $anak->id])->assertForbidden();
        }

        $this->pengasuh->syncRoles([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Livewire::actingAs($this->pengasuh)->test(CatatanKesehatanIndex::class)->assertForbidden();
        Livewire::actingAs($this->pengasuh)->test(CatatanKesehatanDetail::class, ['anak' => $anak->id])->assertForbidden();
    }

    public function test_menu_hanya_tampil_bagi_yang_memiliki_permission(): void
    {
        $menu = route('pengasuh.catatan-kesehatan.index');

        $this->actingAs($this->pengasuh)->get(route('dashboard'))->assertSee($menu, false);

        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($admin)->get(route('dashboard'))->assertDontSee($menu, false);
    }
}
