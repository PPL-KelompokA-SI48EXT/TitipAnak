<?php

namespace App\Livewire\Pengasuh;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Catatan Kesehatan')]
class CatatanKesehatanIndex extends Component
{
    public function render(): View
    {
        $pengasuh = auth()->user();
        abort_unless($pengasuh?->can('lihat catatan kesehatan'), 403);

        return view('livewire.pengasuh.catatan-kesehatan-index', [
            'anak' => Anak::query()
                ->diasuhOleh($pengasuh, today())
                ->with(['kelompokUsia:id,nama', 'catatanKesehatan'])
                ->orderBy('nama_lengkap')
                ->orderBy('id')
                ->get(),
        ]);
    }
}
