<?php

namespace App\Livewire\Admin;

use App\Models\Anak;
use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kelompok Usia')]
class KelompokUsiaIndex extends Component
{
    public ?int $kelompokUsiaIdUntukDihapus = null;

    public function konfirmasiHapus(int $id): void
    {
        $kelompokUsia = KelompokUsia::findOrFail($id);

        $this->kelompokUsiaIdUntukDihapus = $kelompokUsia->id;
    }

    public function batalHapus(): void
    {
        $this->kelompokUsiaIdUntukDihapus = null;
    }

    public function hapus(): void
    {
        if (!$this->kelompokUsiaIdUntukDihapus) {
            return;
        }

        DB::transaction(function () {
            $kelompokUsia = KelompokUsia::query()
                ->lockForUpdate()
                ->findOrFail($this->kelompokUsiaIdUntukDihapus);

            // Periksa seluruh data anak, termasuk yang sudah soft delete.
            $adaAnak = Anak::withTrashed()
                ->where('kelompok_usia_id', $kelompokUsia->id)
                ->exists();

            // Periksa jadwal shift yang menggunakan kelompok usia.
            $adaJadwal = JadwalShift::where(
                'kelompok_usia_id',
                $kelompokUsia->id
            )->exists();

            if ($adaAnak || $adaJadwal) {
                $this->addError(
                    'hapus',
                    'Kelompok usia tidak dapat dihapus karena masih digunakan oleh data anak atau jadwal shift.'
                );

                return;
            }

            $kelompokUsia->delete();

            session()->flash(
                'success',
                'Kelompok usia berhasil dihapus.'
            );

            $this->kelompokUsiaIdUntukDihapus = null;
        });
    }

    public function render(): View
    {
        return view('livewire.admin.kelompok-usia-index', [
            'kelompok' => KelompokUsia::query()
                ->orderBy('usia_min_bulan')
                ->orderBy('nama')
                ->get(),
            'total' => KelompokUsia::count(),
        ]);
    }
}
