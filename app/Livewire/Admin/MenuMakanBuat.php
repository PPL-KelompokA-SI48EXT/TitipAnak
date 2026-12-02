<?php

namespace App\Livewire\Admin;

use App\Models\MenuMakan;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tambah Menu Makan')]
class MenuMakanBuat extends Component
{
    public string $tanggal = '';

    public string $waktu_makan = 'sarapan';

    public string $nama_menu = '';

    public string $deskripsi = '';

    protected function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'waktu_makan' => [
                'required',
                Rule::in(['sarapan', 'makan_siang', 'camilan']),
                Rule::unique('menu_makan', 'waktu_makan')
                    ->where('tanggal', $this->tanggal),
            ],
            'nama_menu' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'tanggal' => 'tanggal menu',
            'waktu_makan' => 'waktu makan',
            'nama_menu' => 'nama menu',
            'deskripsi' => 'deskripsi',
        ];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola master data'), 403);

        $data = $this->validate();

        MenuMakan::create([
            ...$data,
            'dibuat_oleh_id' => auth()->id(),
        ]);

        $this->reset([
            'tanggal',
            'nama_menu',
            'deskripsi',
        ]);

        $this->waktu_makan = 'sarapan';

        session()->flash('sukses', 'Menu makan berhasil ditambahkan.');
    }

    public function render(): View
    {
        return view('livewire.admin.menu-makan-buat');
    }
}
