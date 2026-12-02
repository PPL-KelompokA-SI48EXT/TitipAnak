<?php

namespace App\Livewire\Pengasuh;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail Catatan Kesehatan')]
class CatatanKesehatanDetail extends Component
{
    #[Locked]
    public int $anakId;

    public function mount(int $anak): void
    {
        $pengasuh = auth()->user();
        abort_unless($pengasuh?->can('lihat catatan kesehatan'), 403);

        $this->anakId = Anak::query()
            ->diasuhOleh($pengasuh, today())
            ->findOrFail($anak)
            ->id;
    }

    public function render(): View
    {
        $pengasuh = auth()->user();
        abort_unless($pengasuh?->can('lihat catatan kesehatan'), 403);

        return view('livewire.pengasuh.catatan-kesehatan-detail', [
            'anak' => Anak::query()
                ->diasuhOleh($pengasuh, today())
                ->with(['kelompokUsia:id,nama', 'catatanKesehatan'])
                ->findOrFail($this->anakId),
        ]);
    }
}
