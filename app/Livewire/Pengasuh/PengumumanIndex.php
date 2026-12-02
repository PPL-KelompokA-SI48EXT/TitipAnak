<?php

namespace App\Livewire\Pengasuh;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengumuman')]
class PengumumanIndex extends Component
{
    public function render(): View
    {
        abort_unless(auth()->user()?->can('lihat pengumuman pengasuh'), 403);

        $pengumuman = Pengumuman::query()
            ->where('status', 'terbit')
            ->orderByDesc('terbit_pada')
            ->get();

        return view('livewire.pengasuh.pengumuman-index', [
            'pengumuman' => $pengumuman,
        ]);
    }
}
