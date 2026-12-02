<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use App\Models\CatatanKesehatan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-13b: Orang tua melihat rincian catatan kesehatan satu anak miliknya sendiri
 * (riwayat medis, alergi, pantangan makanan, dan catatan lain). Anak milik orang tua
 * lain atau yang sudah terhapus diperlakukan seolah tidak ada (404, NFR-03).
 */
#[Title('Detail Catatan Kesehatan')]
class CatatanKesehatanDetail extends Component
{
    #[Locked]
    public int $anakId;

    /** Konteks halaman asal ('anak' atau 'pendaftaran' bila dibuka dari halaman tersebut). */
    #[Locked]
    public string $dari = '';

    public bool $konfirmasiHapusTerbuka = false;

    #[Locked]
    public ?int $hapusCatatanId = null;

    public function mount(int $anak): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $this->anakId = $this->anakMilikSendiri($anak)->id;

        $asal = request()->query('dari');
        $this->dari = in_array($asal, ['anak', 'pendaftaran'], true) ? $asal : '';
    }

    /**
     * @return Builder<Anak>
     */
    protected function queryAnakMilikSendiri(): Builder
    {
        return Anak::query()
            ->where('orang_tua_id', auth()->id())
            ->with([
                'kelompokUsia:id,nama,usia_min_bulan,usia_maks_bulan',
                'pendaftaran:id,paket_layanan_id,status',
                'pendaftaran.paketLayanan:id,nama',
                'catatanKesehatan',
            ]);
    }

    /** Anak milik orang tua lain atau yang sudah terhapus diperlakukan seolah tidak ada (NFR-03). */
    protected function anakMilikSendiri(int $id): Anak
    {
        return $this->queryAnakMilikSendiri()->findOrFail($id);
    }

    protected function anakMilikSendiriOpsional(int $id): ?Anak
    {
        return $this->queryAnakMilikSendiri()->find($id);
    }

    protected function kembaliKePendaftaran(Anak $anak): bool
    {
        return $this->dari === 'pendaftaran'
            && $anak->pendaftaran !== null
            && auth()->user()?->can('kelola pendaftaran sendiri');
    }

    protected function tujuanKembali(Anak $anak): string
    {
        if ($this->kembaliKePendaftaran($anak)) {
            return route('orang-tua.pendaftaran.detail', $anak->pendaftaran);
        }

        if ($this->dari === 'anak') {
            return route('orang-tua.anak.detail', $anak);
        }

        return route('orang-tua.catatan-kesehatan.index');
    }

    protected function labelKembali(Anak $anak): string
    {
        if ($this->kembaliKePendaftaran($anak)) {
            return 'Kembali ke Status Pendaftaran';
        }

        if ($this->dari === 'anak') {
            return 'Kembali ke Detail Data Anak';
        }

        return 'Kembali ke Catatan Kesehatan';
    }

    /** Anak dihapus saat halaman detail terbuka: kembali ke daftar dengan pesan, bukan error. */
    protected function anakHilang(): void
    {
        session()->flash('galat', 'Data anak sudah tidak tersedia.');
        $this->redirectRoute('orang-tua.catatan-kesehatan.index');
    }

    public function konfirmasiHapus(): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);
        $anak = $this->anakMilikSendiri($this->anakId);
        abort_if($anak->catatanKesehatan === null, 404);

        $this->konfirmasiHapusTerbuka = true;
        $this->hapusCatatanId = $anak->catatanKesehatan->id;
    }

    public function batalHapus(): void
    {
        $this->konfirmasiHapusTerbuka = false;
        $this->hapusCatatanId = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);
        abort_unless($this->konfirmasiHapusTerbuka && $this->hapusCatatanId !== null, 404);

        $anak = DB::transaction(function (): Anak {
            $anak = Anak::query()
                ->where('orang_tua_id', auth()->id())
                ->lockForUpdate()
                ->findOrFail($this->anakId);

            $catatan = CatatanKesehatan::query()
                ->where('anak_id', $anak->id)
                ->whereKey($this->hapusCatatanId)
                ->lockForUpdate()
                ->firstOrFail();

            $catatan->delete();

            return $anak;
        });

        $this->konfirmasiHapusTerbuka = false;
        $this->hapusCatatanId = null;
        session()->flash('sukses', "Catatan kesehatan {$anak->nama_lengkap} berhasil dihapus.");
        $this->redirectRoute('orang-tua.catatan-kesehatan.detail', $anak);
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $anak = $this->anakMilikSendiriOpsional($this->anakId);

        if ($anak === null) {
            $this->anakHilang();

            return view('livewire.kosong');
        }

        return view('livewire.orang-tua.catatan-kesehatan-detail', [
            'anak' => $anak,
            'pendaftaranDraft' => $anak->pendaftaran?->status === 'draft',
            'kembaliUrl' => $this->tujuanKembali($anak),
            'kembaliLabel' => $this->labelKembali($anak),
        ]);
    }
}
