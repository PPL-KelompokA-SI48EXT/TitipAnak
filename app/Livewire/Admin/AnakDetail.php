<?php

namespace App\Livewire\Admin;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-12c: Admin melihat rincian data satu anak beserta orang tua, pendaftaran,
 * catatan kesehatan, dan penjemput terdaftar yang aktif.
 * PBI-12e: Admin menghapus data anak yang salah input atau tidak jadi mendaftar.
 */
#[Title('Detail Data Anak')]
class AnakDetail extends Component
{
    #[Locked]
    public int $anakId;

    /** Dialog konfirmasi hapus sedang terbuka. */
    public bool $konfirmasiHapusTerbuka = false;

    public function mount(int $anak): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->anakId = $this->cariAnak($anak)->id;
    }

    /**
     * @return Builder<Anak>
     */
    protected function queryAnak(): Builder
    {
        return Anak::query()
            ->with([
                'orangTua:id,nama,email',
                'kelompokUsia:id,nama,usia_min_bulan,usia_maks_bulan',
                'pendaftaran:id,paket_layanan_id,status,created_at,diajukan_pada,diverifikasi_pada',
                'pendaftaran.paketLayanan:id,nama,harga',
                'catatanKesehatan',
                'penjemputTerdaftar' => fn ($query) => $query->where('aktif', true)->orderBy('nama_lengkap'),
            ])
            ->withExists([
                'kehadiran',
                'laporanHarian',
                'laporanInsiden',
                'laporanPerkembangan',
                'izinPenjemputan',
                'tagihan',
            ]);
    }

    protected function cariAnak(int $id): Anak
    {
        return $this->queryAnak()->findOrFail($id);
    }

    protected function cariAnakOpsional(int $id): ?Anak
    {
        return $this->queryAnak()->find($id);
    }

    public function konfirmasiHapus(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = $this->cariAnakOpsional($this->anakId);

        if ($anak === null) {
            $this->anakHilang();

            return;
        }

        $alasan = $anak->alasanTidakBisaDihapus();
        if ($alasan !== null) {
            session()->flash('galat', $alasan);

            return;
        }

        $this->konfirmasiHapusTerbuka = true;
    }

    public function batalHapus(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->konfirmasiHapusTerbuka = false;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = $this->cariAnakOpsional($this->anakId);
        $this->konfirmasiHapusTerbuka = false;

        if ($anak === null) {
            $this->anakHilang();

            return;
        }

        $nama = $anak->nama_lengkap;
        $galat = $anak->hapusOlehAdmin();

        if ($galat !== null) {
            session()->flash('galat', $galat);

            return;
        }

        session()->flash('sukses', "Data anak {$nama} berhasil dihapus.");

        $this->redirectRoute('admin.anak.index');
    }

    /** Anak dihapus saat halaman detail terbuka: kembali ke daftar dengan pesan, bukan error. */
    protected function anakHilang(): void
    {
        session()->flash('galat', 'Data anak sudah tidak ada atau sudah dihapus sebelumnya.');
        $this->redirectRoute('admin.anak.index');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = $this->cariAnakOpsional($this->anakId);

        if ($anak === null) {
            $this->anakHilang();

            return view('livewire.kosong');
        }

        return view('livewire.admin.anak-detail', [
            'anak' => $anak,
            'profilOrangTua' => DB::table('profil_orang_tua')
                ->where('pengguna_id', $anak->orang_tua_id)
                ->first(['no_hp', 'alamat', 'pekerjaan', 'kontak_darurat']),
            'bisaPeriksaPendaftaran' => $anak->pendaftaran !== null
                && in_array($anak->pendaftaran->status, PendaftaranIndex::STATUS_MASUK, true),
            'bisaDihapus' => $anak->bisaDihapus(),
        ]);
    }
}
