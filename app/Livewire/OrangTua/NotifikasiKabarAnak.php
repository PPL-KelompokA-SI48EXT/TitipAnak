<?php

namespace App\Livewire\OrangTua;

use App\Models\KabarAnak;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class NotifikasiKabarAnak extends Component
{
    public function buka(int $id): void
    {
        $kabar = $this->untukOrangTua()->findOrFail($id);

        $kabar->tandaiDibaca();

        $this->redirectRoute('orang-tua.kabar-hari-ini', ['pembaruan' => $kabar->id]);
    }

    public function render(): View
    {
        $kabar = $this->untukOrangTua();

        return view('livewire.orang-tua.notifikasi-kabar-anak', [
            'jumlah' => (clone $kabar)->whereNull('dibaca_pada')->count(),
            'notifikasi' => $kabar->with('anak:id,nama_lengkap')
                ->orderByRaw('CASE WHEN dibaca_pada IS NULL THEN 0 ELSE 1 END')
                ->orderByDesc('id')->limit(8)->get(),
        ]);
    }

    private function untukOrangTua(): Builder
    {
        $user = auth()->user();
        abort_unless($user?->can('lihat jadwal anak'), 403);

        return KabarAnak::query()->untukOrangTua($user);
    }
}
