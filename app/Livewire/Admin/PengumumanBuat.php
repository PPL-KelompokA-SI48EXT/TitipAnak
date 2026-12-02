<?php

namespace App\Livewire\Admin;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Buat Pengumuman')]
class PengumumanBuat extends Component
{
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

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola pengumuman'), 403);

        $data = $this->validate();

        Pengumuman::create([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'status' => $data['status'],
            'terbit_pada' => $data['status'] === 'terbit' ? now() : null,
            'dibuat_oleh_id' => auth()->id(),
        ]);

        session()->flash('sukses', 'Pengumuman berhasil dibuat.');

        $this->redirectRoute('admin.pengumuman.buat');
    }

    public function render(): View
    {
        return view('livewire.admin.pengumuman-buat');
    }
}
