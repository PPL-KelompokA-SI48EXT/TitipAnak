<?php

namespace App\Livewire\Admin;

use App\Models\Anak;
use App\Models\KelompokUsia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PBI-12c: Admin melihat daftar seluruh anak yang terdaftar di daycare,
 * lengkap dengan filter status, kelompok usia, dan pencarian nama anak atau orang tua.
 * PBI-12e: Admin menghapus data anak yang salah input atau tidak jadi mendaftar.
 */
#[Title('Data Anak')]
class AnakIndex extends Component
{
    use WithPagination;

    /** Tab status anak, sesuai urutan tampilan. */
    public const STATUS_URUT = ['aktif', 'menunggu', 'nonaktif'];

    /** Tab status: '' = semua anak. */
    #[Url(except: '')]
    public string $status = '';

    /** Filter kelompok usia: '' = semua, 'belum' = belum ditetapkan, atau ID kelompok usia. */
    #[Url(except: '')]
    public string $kelompok = '';

    /** Kata kunci pencarian: nama anak atau nama orang tua. */
    #[Url(except: '')]
    public string $q = '';

    /** Anak yang sedang menunggu konfirmasi hapus (null = dialog tertutup). */
    #[Locked]
    public ?int $hapusId = null;

    public function updated(string $name): void
    {
        if (in_array($name, ['status', 'kelompok', 'q'], true)) {
            $this->resetPage();
        }
    }

    public function pilihStatus(string $status): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->status = in_array($status, self::STATUS_URUT, true) ? $status : '';
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->reset('status', 'kelompok', 'q');
        $this->resetPage();
    }

    public function konfirmasiHapus(int $id): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = Anak::query()
            ->with('pendaftaran:id,status')
            ->find($id);

        if ($anak === null) {
            session()->flash('galat', 'Data anak sudah tidak ada atau sudah dihapus sebelumnya.');

            return;
        }

        $alasan = $anak->alasanTidakBisaDihapus();
        if ($alasan !== null) {
            session()->flash('galat', $alasan);

            return;
        }

        $this->hapusId = $anak->id;
    }

    public function batalHapus(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->hapusId = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = $this->hapusId ? Anak::query()->find($this->hapusId) : null;
        $this->hapusId = null;

        if ($anak === null) {
            session()->flash('galat', 'Data anak sudah tidak ada atau sudah dihapus sebelumnya.');

            return;
        }

        $nama = $anak->nama_lengkap;
        $galat = $anak->hapusOlehAdmin();

        if ($galat !== null) {
            session()->flash('galat', $galat);

            return;
        }

        session()->flash('sukses', "Data anak {$nama} berhasil dihapus.");
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $statusAktif = in_array($this->status, self::STATUS_URUT, true) ? $this->status : '';
        $kelompokList = KelompokUsia::query()
            ->orderBy('usia_min_bulan')
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $kelompokAktif = match (true) {
            $this->kelompok === 'belum' => 'belum',
            ctype_digit($this->kelompok) && $kelompokList->contains('id', (int) $this->kelompok) => $this->kelompok,
            default => '',
        };

        $kataKunci = trim($this->q);
        $riwayatRelasi = [
            'kehadiran',
            'laporanHarian',
            'laporanInsiden',
            'laporanPerkembangan',
            'izinPenjemputan',
            'tagihan',
        ];

        $anak = Anak::query()
            ->with([
                'orangTua:id,nama,email',
                'kelompokUsia:id,nama',
                'pendaftaran:id,paket_layanan_id,status',
                'pendaftaran.paketLayanan:id,nama',
            ])
            ->withExists($riwayatRelasi)
            ->when($statusAktif !== '', fn (Builder $query) => $query->where('status', $statusAktif))
            ->when($kelompokAktif === 'belum', fn (Builder $query) => $query->whereNull('kelompok_usia_id'))
            ->when(
                $kelompokAktif !== '' && $kelompokAktif !== 'belum',
                fn (Builder $query) => $query->where('kelompok_usia_id', (int) $kelompokAktif)
            )
            ->when($kataKunci !== '', fn (Builder $query) => $query->where(fn (Builder $cari) => $cari
                ->where('nama_lengkap', 'like', "%{$kataKunci}%")
                ->orWhereHas('orangTua', fn (Builder $ortu) => $ortu->where('nama', 'like', "%{$kataKunci}%"))
            ))
            ->orderByRaw("CASE status WHEN 'aktif' THEN 0 WHEN 'menunggu' THEN 1 ELSE 2 END")
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->paginate(12);

        // Halaman terakhir bisa kosong setelah anak di dalamnya dihapus.
        if ($anak->isEmpty() && $anak->currentPage() > 1) {
            $this->setPage($anak->lastPage());

            return $this->render();
        }

        $jumlah = Anak::query()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $hapusAnak = $this->hapusId
            ? Anak::query()
                ->with([
                    'orangTua:id,nama',
                    'pendaftaran:id,paket_layanan_id,status',
                    'pendaftaran.paketLayanan:id,nama',
                ])
                ->withExists($riwayatRelasi)
                ->find($this->hapusId)
            : null;

        return view('livewire.admin.anak-index', [
            'anak' => $anak,
            'statusAktif' => $statusAktif,
            'kelompokAktif' => $kelompokAktif,
            'kelompokList' => $kelompokList,
            'jumlah' => $jumlah,
            'jumlahSemua' => (int) $jumlah->sum(),
            'hapusAnak' => $hapusAnak,
        ]);
    }
}
