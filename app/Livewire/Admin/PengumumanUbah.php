<?php

namespace App\Livewire\Admin;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ubah Pengumuman')]
class PengumumanUbah extends Component
{
    public Pengumuman $pengumuman;

    public string $judul = '';

    public string $isi = '';

    public string $status = 'draf';

    protected function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string'],
            'status' => ['required', 'in:draf,terbit'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'judul' => 'judul pengumuman',
            'isi' => 'isi pengumuman',
            'status' => 'status pengumuman',
        ];
    }

    public function mount(Pengumuman $pengumuman): void
    {
        abort_unless(auth()->user()?->can('kelola pengumuman'), 403);

        $this->pengumuman = $pengumuman;
        $this->judul = $pengumuman->judul;
        $this->isi = $pengumuman->isi;
        $this->status = $pengumuman->status;
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola pengumuman'), 403);

        $data = $this->validate();

        $terbitPada = $data['status'] === 'terbit'
            ? ($this->pengumuman->status === 'terbit'
                ? $this->pengumuman->terbit_pada ?? now()
                : now())
            : null;

        $this->pengumuman->update([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'status' => $data['status'],
            'terbit_pada' => $terbitPada,
        ]);

        session()->flash('sukses', 'Pengumuman berhasil diperbarui.');

        $this->redirectRoute('admin.pengumuman.index');
    }

    public function render(): View
    {
        return view('livewire.admin.pengumuman-ubah');
    }
}
