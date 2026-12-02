<?php

namespace App\Livewire\Admin;

use App\Models\KelompokUsia;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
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

    protected function rules(): array
    {
        return [
            'nama' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kelompok_usia', 'nama')
                    ->ignore($this->kelompokUsia->id),
            ],
            'usia_min_bulan' => ['required', 'integer', 'min:0'],
            'usia_maks_bulan' => [
                'required',
                'integer',
                'gte:usia_min_bulan',
            ],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'nama' => 'nama kelompok usia',
            'usia_min_bulan' => 'usia minimum',
            'usia_maks_bulan' => 'usia maksimum',
            'kapasitas' => 'kapasitas',
            'deskripsi' => 'deskripsi',
        ];
    }

    public function update(): void
    {
        abort_unless(auth()->user()?->can('kelola master data'), 403);

        $data = $this->validate();

        $this->kelompokUsia->update($data);

        session()->flash('sukses', 'Kelompok usia berhasil diperbarui.');

        $this->redirectRoute('admin.kelompok-usia.index');
    }

    public function render(): View
    {
        return view('livewire.admin.kelompok-usia-ubah');
    }
}
