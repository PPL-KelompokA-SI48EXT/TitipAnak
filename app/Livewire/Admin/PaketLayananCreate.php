<?php

namespace App\Livewire\Admin;

use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tambah Paket Layanan')]
class PaketLayananCreate extends Component
{
    public string $nama = '';

    public string $kelompok_usia_id = '';

    public string $deskripsi = '';

    public string $harga = '';

    public string $durasi_hari = '30';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('paket_layanan', 'nama')],
            'kelompok_usia_id' => ['nullable', 'integer', Rule::exists('kelompok_usia', 'id')],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999.99'],
            'durasi_hari' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'nama' => 'nama paket',
            'kelompok_usia_id' => 'kelompok usia',
            'deskripsi' => 'deskripsi',
            'harga' => 'tarif',
            'durasi_hari' => 'durasi layanan',
        ];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola master data'), 403);

        $data = $this->validate();
        $data['kelompok_usia_id'] = $data['kelompok_usia_id'] !== '' && $data['kelompok_usia_id'] !== null
            ? (int) $data['kelompok_usia_id']
            : null;
        $data['deskripsi'] = $data['deskripsi'] !== '' ? $data['deskripsi'] : null;
        $data['durasi_hari'] = (int) $data['durasi_hari'];
        $data['aktif'] = true;

        PaketLayanan::create($data);

        $this->reset('nama', 'kelompok_usia_id', 'deskripsi', 'harga');
        $this->durasi_hari = '30';
        session()->flash('sukses', 'Paket layanan berhasil ditambahkan.');

        $this->redirectRoute('admin.paket-layanan.index');
    }

    public function render(): View
    {
        return view('livewire.admin.paket-layanan-create', [
            'kelompokUsia' => KelompokUsia::query()->orderBy('usia_min_bulan')->get(['id', 'nama', 'usia_min_bulan', 'usia_maks_bulan']),
        ]);
    }
}
