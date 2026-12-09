<?php

namespace App\Livewire\OrangTua;

use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use App\Models\Pendaftaran;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-11a: Orang tua membuat pendaftaran dan memilih paket layanan. Status awal Draft.
 */
#[Title('Buat Pendaftaran')]
class PendaftaranBuat extends Component
{
    public string $paket_layanan_id = '';

    public string $filter_kelompok_usia_id = '';

    public function mount(): void
    {
        $pilihan = request()->query('paket') ?? session('paket_pilihan_id');

        if (is_numeric($pilihan)) {
            $paket = PaketLayanan::query()
                ->where('aktif', true)
                ->whereKey((int) $pilihan)
                ->first(['id', 'kelompok_usia_id']);

            if ($paket !== null) {
                $this->paket_layanan_id = (string) $paket->id;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'paket_layanan_id' => [
                'required',
                'integer',
                fn (string $attribute, mixed $value, \Closure $fail) => PaketLayanan::where('aktif', true)->whereKey($value)->exists()
                    ?: $fail('Pilih paket layanan yang tersedia.'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['paket_layanan_id' => 'paket layanan'];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola pendaftaran sendiri'), 403);

        $data = $this->validate();

        Pendaftaran::create([
            'orang_tua_id' => auth()->id(),
            'paket_layanan_id' => $data['paket_layanan_id'],
            'status' => 'draft',
        ]);

        session()->forget('paket_pilihan_id');
        session()->flash('sukses', 'Pendaftaran disimpan sebagai Draft. Lengkapi data anak untuk mengajukannya.');

        $this->redirectRoute('orang-tua.pendaftaran.index');
    }

    public function render(): View
    {
        $query = PaketLayanan::query()
            ->with('kelompokUsia:id,nama,usia_min_bulan,usia_maks_bulan')
            ->where('aktif', true);

        if ($this->filter_kelompok_usia_id !== '') {
            $kelompokId = (int) $this->filter_kelompok_usia_id;
            $query->where(function ($q) use ($kelompokId) {
                $q->where('kelompok_usia_id', $kelompokId)
                    ->orWhereNull('kelompok_usia_id');
            });
        }

        return view('livewire.orang-tua.pendaftaran-buat', [
            'kelompokUsia' => KelompokUsia::query()->orderBy('usia_min_bulan')->get(['id', 'nama', 'usia_min_bulan', 'usia_maks_bulan']),
            'paket' => $query->orderBy('harga')->get(['id', 'nama', 'kelompok_usia_id', 'deskripsi', 'harga', 'durasi_hari']),
        ]);
    }
}
