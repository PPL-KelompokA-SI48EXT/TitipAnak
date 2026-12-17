<?php

namespace App\Livewire\Admin;

use App\Models\KelompokUsia;
use App\Models\PaketLayanan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Paket Layanan')]
class PaketLayananIndex extends Component
{
    private const PERMISSION_KELOLA_MASTER_DATA = 'kelola master data';

    public ?int $editingId = null;

    public string $editKelompokUsiaId = '';

    public string $editDeskripsi = '';

    public string $editHarga = '';

    public string $editDurasiHari = '30';

    public bool $editAktif = true;

    public ?int $deletingId = null;

    public ?string $deletingName = null;

    /**
     * @return array<string, mixed>
     */
    protected function editRules(): array
    {
        return [
            'editKelompokUsiaId' => ['nullable', 'integer', Rule::exists('kelompok_usia', 'id')],
            'editDeskripsi' => ['nullable', 'string'],
            'editHarga' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999.99'],
            'editDurasiHari' => ['required', 'integer', 'min:1', 'max:365'],
            'editAktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'editKelompokUsiaId' => 'kelompok usia',
            'editDeskripsi' => 'deskripsi',
            'editHarga' => 'tarif',
            'editDurasiHari' => 'durasi layanan',
            'editAktif' => 'status aktif',
        ];
    }

    public function mulaiEdit(int $paketId): void
    {
        abort_unless(auth()->user()?->can(self::PERMISSION_KELOLA_MASTER_DATA), 403);

        $paket = PaketLayanan::findOrFail($paketId);

        $this->editingId = $paket->id;
        $this->editKelompokUsiaId = $paket->kelompok_usia_id ? (string) $paket->kelompok_usia_id : '';
        $this->editDeskripsi = $paket->deskripsi ?? '';
        $this->editHarga = (string) $paket->harga;
        $this->editDurasiHari = (string) ($paket->durasi_hari ?? 30);
        $this->editAktif = $paket->aktif;
        $this->resetValidation();
    }

    public function simpanEdit(): void
    {
        abort_unless(auth()->user()?->can(self::PERMISSION_KELOLA_MASTER_DATA), 403);
        abort_if($this->editingId === null, 404);

        $data = $this->validate($this->editRules());
        $paket = PaketLayanan::findOrFail($this->editingId);

        $paket->update([
            'kelompok_usia_id' => $data['editKelompokUsiaId'] !== '' && $data['editKelompokUsiaId'] !== null
                ? (int) $data['editKelompokUsiaId']
                : null,
            'deskripsi' => $data['editDeskripsi'] !== '' ? $data['editDeskripsi'] : null,
            'harga' => $data['editHarga'],
            'durasi_hari' => (int) $data['editDurasiHari'],
            'aktif' => $data['editAktif'],
        ]);

        $this->batalEdit();
        session()->flash('sukses', 'Paket layanan berhasil diperbarui.');
    }

    public function batalEdit(): void
    {
        abort_unless(auth()->user()?->can(self::PERMISSION_KELOLA_MASTER_DATA), 403);

        $this->reset('editingId', 'editKelompokUsiaId', 'editDeskripsi', 'editHarga');
        $this->editDurasiHari = '30';
        $this->editAktif = true;
        $this->resetValidation();
    }

    public function toggleAktif(int $paketId): void
    {
        abort_unless(auth()->user()?->can(self::PERMISSION_KELOLA_MASTER_DATA), 403);

        $paket = PaketLayanan::findOrFail($paketId);
        $paket->update(['aktif' => ! $paket->aktif]);

        session()->flash('sukses', $paket->aktif
            ? 'Paket layanan diaktifkan.'
            : 'Paket layanan dinonaktifkan.');
    }

    public function bukaKonfirmasiHapus(int $paketId): void
    {
        abort_unless(auth()->user()?->can(self::PERMISSION_KELOLA_MASTER_DATA), 403);

        $paket = PaketLayanan::findOrFail($paketId);
        $this->deletingId = $paket->id;
        $this->deletingName = $paket->nama;
        $this->resetValidation('hapus');
    }

    public function batalHapus(): void
    {
        abort_unless(auth()->user()?->can(self::PERMISSION_KELOLA_MASTER_DATA), 403);

        $this->reset('deletingId', 'deletingName');
        $this->resetValidation('hapus');
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can(self::PERMISSION_KELOLA_MASTER_DATA), 403);
        abort_if($this->deletingId === null, 404);

        $paket = PaketLayanan::find($this->deletingId);

        if ($paket === null) {
            $this->batalHapus();

            return;
        }

        $id = $paket->id;

        if (DB::table('pendaftaran')->where('paket_layanan_id', $id)->exists()) {
            $this->addError('hapus', 'Paket layanan tidak dapat dihapus karena sudah digunakan oleh pendaftaran.');

            return;
        }

        try {
            $paket->delete();
        } catch (QueryException $exception) {
            if (! $this->isRestrictiveForeignKeyFailure($exception)) {
                throw $exception;
            }

            $this->addError('hapus', 'Paket layanan tidak dapat dihapus karena baru saja digunakan oleh pendaftaran.');

            return;
        }

        $this->reset('deletingId', 'deletingName');

        if ($this->editingId === $id) {
            $this->batalEdit();
        }

        $this->resetValidation('hapus');
        session()->flash('sukses', 'Paket layanan berhasil dihapus permanen.');
    }

    private function isRestrictiveForeignKeyFailure(QueryException $exception): bool
    {
        return in_array($exception->getCode(), ['23000', '23503'], true)
            && str_contains(strtolower($exception->getMessage()), 'foreign key');
    }

    public function render(): View
    {
        return view('livewire.admin.paket-layanan-index', [
            'kelompokUsia' => KelompokUsia::query()->orderBy('usia_min_bulan')->get(['id', 'nama', 'usia_min_bulan', 'usia_maks_bulan']),
            'paketLayanan' => PaketLayanan::query()
                ->with('kelompokUsia:id,nama,usia_min_bulan,usia_maks_bulan')
                ->orderByDesc('aktif')
                ->orderBy('nama')
                ->orderBy('id')
                ->get(),
        ]);
    }
}