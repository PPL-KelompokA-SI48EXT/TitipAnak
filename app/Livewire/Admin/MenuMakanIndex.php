<?php

namespace App\Livewire\Admin;

use App\Models\MenuMakan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Daftar Menu Makan')]
class MenuMakanIndex extends Component
{
    public ?int $menuMakanIdToDelete = null;

    public function konfirmasiHapus(int $id): void
    {
        $this->menuMakanIdToDelete = $id;
    }

    public function batalHapus(): void
    {
        $this->menuMakanIdToDelete = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola master data'), 403);

        if (!$this->menuMakanIdToDelete) {
            return;
        }

        $menuMakan = MenuMakan::findOrFail($this->menuMakanIdToDelete);

        $menuMakan->delete();

        $this->menuMakanIdToDelete = null;

        session()->flash('sukses', 'Menu makan berhasil dihapus.');
    }

    public function render(): View
    {
        $menuMakan = MenuMakan::with('pembuat')
            ->orderByDesc('tanggal')
            ->orderBy('waktu_makan')
            ->get();

        return view('livewire.admin.menu-makan-index', [
            'menuMakan' => $menuMakan,
        ]);
    }
}
