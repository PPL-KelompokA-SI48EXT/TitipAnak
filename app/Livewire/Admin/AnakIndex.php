<?php

namespace App\Livewire\Admin;

use App\Models\Anak;
use App\Models\KelompokUsia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * PBI-12c: Admin melihat daftar seluruh anak yang terdaftar di daycare,
 * lengkap dengan filter status, kelompok usia, dan pencarian nama anak atau orang tua.
 */
#[Title('Data Anak')]
class AnakIndex extends Component
{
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

    public function pilihStatus(string $status): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->status = in_array($status, self::STATUS_URUT, true) ? $status : '';
    }

    public function resetFilter(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->reset('status', 'kelompok', 'q');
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

        $anak = Anak::query()
            ->with([
                'orangTua:id,nama,email',
                'kelompokUsia:id,nama',
                'pendaftaran:id,paket_layanan_id,status',
                'pendaftaran.paketLayanan:id,nama',
            ])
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
            ->get();

        $jumlah = Anak::query()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return view('livewire.admin.anak-index', [
            'anak' => $anak,
            'statusAktif' => $statusAktif,
            'kelompokAktif' => $kelompokAktif,
            'kelompokList' => $kelompokList,
            'jumlah' => $jumlah,
            'jumlahSemua' => (int) $jumlah->sum(),
        ]);
    }
}
