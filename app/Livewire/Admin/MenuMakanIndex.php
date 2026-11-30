<?php

namespace App\Livewire\Admin;

use App\Models\MenuMakan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Daftar Menu Makan')]
class MenuMakanIndex extends Component
{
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
