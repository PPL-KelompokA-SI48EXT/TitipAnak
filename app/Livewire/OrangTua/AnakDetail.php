<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-12b: Orang tua melihat rincian data satu anak miliknya sendiri
 * (identitas, kelompok usia, status pendaftaran, catatan kesehatan, dan penjemput aktif).
 * Anak milik orang tua lain atau yang sudah terhapus diperlakukan seolah tidak ada (404).
 */
#[Title('Detail Data Anak')]
class AnakDetail extends Component
{
    #[Locked]
    public int $anakId;

    public function mount(int $anak): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $this->anakId = $this->anakMilikSendiri($anak)->id;
    }

    /** Anak milik orang tua lain diperlakukan seolah tidak ada (NFR-03). */
    protected function anakMilikSendiri(int $id): Anak
    {
        return Anak::query()
            ->where('orang_tua_id', auth()->id())
            ->with([
                'kelompokUsia:id,nama,usia_min_bulan,usia_maks_bulan',
                'pendaftaran:id,paket_layanan_id,status,created_at,diajukan_pada,diverifikasi_pada',
                'pendaftaran.paketLayanan:id,nama,harga',
                'catatanKesehatan',
                'penjemputTerdaftar' => fn ($query) => $query->where('aktif', true)->orderBy('nama_lengkap'),
            ])
            ->findOrFail($id);
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        return view('livewire.orang-tua.anak-detail', [
            'anak' => $this->anakMilikSendiri($this->anakId),
        ]);
    }
}
