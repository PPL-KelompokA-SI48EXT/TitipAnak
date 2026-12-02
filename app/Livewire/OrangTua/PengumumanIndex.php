<?php

namespace App\Livewire\OrangTua;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengumuman')]
class PengumumanIndex extends Component
{
    public function render(): View
    {
        abort_unless(auth()->user()?->can('lihat pengumuman orang tua'), 403);

        $pengumuman = Pengumuman::query()
            ->where('status', 'terbit')
            ->orderByDesc('terbit_pada')
            ->get();

        return view('livewire.orang-tua.pengumuman-index', [
            'pengumuman' => $pengumuman,
        ]);
    }
}
