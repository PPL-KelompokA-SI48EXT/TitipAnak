<?php

namespace App\Livewire\Admin;

use App\Models\MenuMakan;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ubah Menu Makan')]
class MenuMakanUbah extends Component
{
    public int $menuMakanId;

    public string $tanggal = '';

    public string $waktu_makan = 'sarapan';

    public string $nama_menu = '';

    public string $deskripsi = '';

    public function mount(MenuMakan $menuMakan): void
    {
        $this->menuMakanId = $menuMakan->id;
        $this->tanggal = $menuMakan->tanggal->format('Y-m-d');
        $this->waktu_makan = $menuMakan->waktu_makan;
        $this->nama_menu = $menuMakan->nama_menu;
        $this->deskripsi = $menuMakan->deskripsi ?? '';
    }

    protected function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'waktu_makan' => [
                'required',
                Rule::in(['sarapan', 'makan_siang', 'camilan']),
                Rule::unique('menu_makan', 'waktu_makan')
                    ->where('tanggal', $this->tanggal)
                    ->ignore($this->menuMakanId),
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

        $menuMakan = MenuMakan::findOrFail($this->menuMakanId);

        $menuMakan->update($data);

        session()->flash('sukses', 'Menu makan berhasil diperbarui.');

        $this->redirectRoute('admin.menu-makan.index');
    }

    public function render(): View
    {
        return view('livewire.admin.menu-makan-ubah');
    }
}
