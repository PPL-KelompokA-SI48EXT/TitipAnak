<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use App\Models\Pendaftaran;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-12b: Orang tua melihat daftar data anak miliknya sendiri (identitas, kelompok usia,
 * status anak, dan pendaftaran terkait). Hanya baca; isolasi privasi mengikuti orang_tua_id.
 */
#[Title('Data Anak')]
class AnakIndex extends Component
{
    public function render(): View
    {
        $orangTua = auth()->user();
        abort_unless($orangTua?->can('kelola data anak'), 403);

        $anak = Anak::query()
            ->where('orang_tua_id', $orangTua->id)
            ->with([
                'kelompokUsia:id,nama',
                'pendaftaran:id,paket_layanan_id,status',
                'pendaftaran.paketLayanan:id,nama',
            ])
            ->orderByRaw("CASE status WHEN 'aktif' THEN 0 WHEN 'menunggu' THEN 1 ELSE 2 END")
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get();

        $pendaftaranTanpaAnak = Pendaftaran::query()
            ->where('orang_tua_id', $orangTua->id)
            ->where('status', 'draft')
            ->whereDoesntHave('anak')
            ->with('paketLayanan:id,nama')
            ->latest('id')
            ->get(['id', 'paket_layanan_id']);

        return view('livewire.orang-tua.anak-index', [
            'anak' => $anak,
            'pendaftaranTanpaAnak' => $pendaftaranTanpaAnak,
        ]);
    }
}
