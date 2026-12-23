<?php

namespace App\Livewire\Pengasuh;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Catatan Kesehatan')]
class CatatanKesehatanIndex extends Component
{
    /** Kata kunci pencarian nama anak. */
    #[Url(except: '')]
    public string $q = '';

    public function render(): View
    {
        $pengasuh = auth()->user();
        abort_unless($pengasuh?->can('lihat catatan kesehatan'), 403);

        $kataKunci = trim($this->q);

        return view('livewire.pengasuh.catatan-kesehatan-index', [
            'anak' => Anak::query()
                ->diasuhOleh($pengasuh, today())
                ->when($kataKunci !== '', fn (Builder $query) => $query->where('nama_lengkap', 'like', "%{$kataKunci}%"))
                ->with(['kelompokUsia:id,nama', 'catatanKesehatan'])
                ->orderBy('nama_lengkap')
                ->orderBy('id')
                ->get(),
        ]);
    }
}
