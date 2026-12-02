<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-13b: Orang tua melihat daftar catatan kesehatan seluruh anak miliknya sendiri
 * (riwayat medis, alergi, pantangan makanan, dan catatan lain). Hanya baca; isolasi
 * privasi mengikuti orang_tua_id (NFR-03).
 */
#[Title('Catatan Kesehatan')]
class CatatanKesehatanIndex extends Component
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
                'catatanKesehatan',
            ])
            ->orderByRaw("CASE status WHEN 'aktif' THEN 0 WHEN 'menunggu' THEN 1 ELSE 2 END")
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get();

        $anakBelumDiisi = $anak
            ->filter(fn (Anak $a) => $a->catatanKesehatan === null)
            ->values();

        return view('livewire.orang-tua.catatan-kesehatan-index', [
            'anak' => $anak,
            'anakBelumDiisi' => $anakBelumDiisi,
        ]);
    }
}
