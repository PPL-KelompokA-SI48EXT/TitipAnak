<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use App\Models\CatatanKesehatan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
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
    #[Locked]
    public ?int $hapusId = null;

    #[Locked]
    public ?int $hapusCatatanId = null;

    public function konfirmasiHapus(int $anakId): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $anak = Anak::query()
            ->where('orang_tua_id', auth()->id())
            ->whereHas('catatanKesehatan')
            ->with('catatanKesehatan')
            ->findOrFail($anakId);

        $this->hapusId = $anak->id;
        $this->hapusCatatanId = $anak->catatanKesehatan->id;
    }

    public function batalHapus(): void
    {
        $this->hapusId = null;
        $this->hapusCatatanId = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);
        abort_if($this->hapusId === null || $this->hapusCatatanId === null, 404);

        $anak = DB::transaction(function (): Anak {
            $anak = Anak::query()
                ->where('orang_tua_id', auth()->id())
                ->lockForUpdate()
                ->findOrFail($this->hapusId);

            $catatan = CatatanKesehatan::query()
                ->where('anak_id', $anak->id)
                ->whereKey($this->hapusCatatanId)
                ->lockForUpdate()
                ->firstOrFail();

            $catatan->delete();

            return $anak;
        });

        $this->hapusId = null;
        $this->hapusCatatanId = null;
        session()->flash('sukses', "Catatan kesehatan {$anak->nama_lengkap} berhasil dihapus.");
    }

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
            'anakDihapus' => $anak->firstWhere('id', $this->hapusId),
        ]);
    }
}
