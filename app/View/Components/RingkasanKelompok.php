<?php

namespace App\View\Components;

use App\Models\JadwalKegiatan;
use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use App\Support\MenuHarian;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Ringkasan sebuah kelompok usia: siapa pengasuhnya tiap hari (PBI-14), kegiatan hariannya (PBI-15),
 * dan menu makan hari ini (PBI-06). Dipakai saat Admin menetapkan kelompok usia anak, supaya jelas
 * pengasuh, kegiatan, dan menu yang akan didapat anak itu.
 */
class RingkasanKelompok extends Component
{
    public ?KelompokUsia $kelompok;

    /** @var Collection<int, Collection<int, JadwalShift>> shift rutin per hari (1 = Senin) */
    public Collection $shiftPerHari;

    /** @var Collection<int, JadwalKegiatan> */
    public Collection $kegiatan;

    public Collection $menu;

    public function __construct(int|string|null $kelompokId)
    {
        $this->kelompok = $kelompokId ? KelompokUsia::query()->withCount('anak')->find((int) $kelompokId) : null;

        $this->shiftPerHari = $this->kelompok
            ? JadwalShift::query()
                ->where('kelompok_usia_id', $this->kelompok->id)
                ->with('pengasuh:id,nama')
                ->orderBy('hari')->orderBy('jam_mulai')
                ->get()
                ->groupBy('hari')
            : collect();

        $this->kegiatan = $this->kelompok
            ? JadwalKegiatan::harianUntukKelompok(collect([$this->kelompok->id]), today())->get($this->kelompok->id, collect())
            : collect();

        $this->menu = $this->kelompok ? MenuHarian::pada() : collect();
    }

    public function render(): View
    {
        return view('components.ringkasan-kelompok', ['hariList' => JadwalShift::HARI]);
    }
}
