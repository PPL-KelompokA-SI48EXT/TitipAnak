<?php

namespace App\Livewire\Admin;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Daftar Pengumuman')]
class PengumumanIndex extends Component
{
    public ?int $pengumumanIdToDelete = null;

    public function konfirmasiHapus(int $id): void
    {
        abort_unless(auth()->user()?->can('kelola pengumuman'), 403);

        $this->pengumumanIdToDelete = $id;
    }

    public function batalHapus(): void
    {
        $this->pengumumanIdToDelete = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola pengumuman'), 403);

        $pengumuman = Pengumuman::findOrFail($this->pengumumanIdToDelete);
        $pengumuman->delete();

        $this->pengumumanIdToDelete = null;

        session()->flash('sukses', 'Pengumuman berhasil dihapus.');
    }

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
