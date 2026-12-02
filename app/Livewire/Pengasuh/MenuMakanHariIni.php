<?php

namespace App\Livewire\Pengasuh;

use App\Models\MenuMakan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Menu Makan Hari Ini')]
class MenuMakanHariIni extends Component
{
    public function render(): View
    {
        $menuMakan = MenuMakan::query()
            ->whereDate('tanggal', today())
            ->orderBy('waktu_makan')
            ->get()
            ->keyBy('waktu_makan');

        return view('livewire.pengasuh.menu-makan-hari-ini', [
            'menuMakan' => $menuMakan,
        ]);
    }
}
