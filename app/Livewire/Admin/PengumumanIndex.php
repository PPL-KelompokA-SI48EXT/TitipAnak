<?php

namespace App\Livewire\Admin;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Daftar Pengumuman')]
class PengumumanIndex extends Component
{
    public function render(): View
    {
        abort_unless(auth()->user()?->can('kelola pengumuman'), 403);

        $pengumuman = Pengumuman::query()
            ->with('pembuat')
            ->where('status', 'terbit')
            ->orderByDesc('terbit_pada')
            ->get();

        return view('livewire.admin.pengumuman-index', [
            'pengumuman' => $pengumuman,
        ]);
    }
}
