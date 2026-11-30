<?php

namespace App\Livewire\Admin;

use App\Models\KelompokUsia;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ubah Kelompok Usia')]
class KelompokUsiaUbah extends Component
{
    public KelompokUsia $kelompokUsia;

    public string $nama = '';

    public string $usia_min_bulan = '';

    public string $usia_maks_bulan = '';

    public string $kapasitas = '';

    public string $deskripsi = '';

    public function mount(KelompokUsia $kelompokUsia): void
    {
        $this->kelompokUsia = $kelompokUsia;

        $this->nama = $kelompokUsia->nama;
        $this->usia_min_bulan = (string) $kelompokUsia->usia_min_bulan;
        $this->usia_maks_bulan = (string) $kelompokUsia->usia_maks_bulan;
        $this->kapasitas = (string) $kelompokUsia->kapasitas;
        $this->deskripsi = $kelompokUsia->deskripsi ?? '';
    }

    public function render(): View
    {
        return view('livewire.admin.kelompok-usia-ubah');
    }
}