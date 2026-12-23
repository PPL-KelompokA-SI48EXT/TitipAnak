<?php

namespace App\Livewire\OrangTua;

use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Tagihan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Tagihan Saya')]
class TagihanIndex extends Component
{
    use WithFileUploads;

    public ?int $uploadingTagihanId = null;

    public string $uploadingTagihanNomor = '';

    public float $uploadingTagihanJumlah = 0;

    public $buktiPembayaran;

    public ?int $deletingPembayaranId = null;

    public string $deletingPembayaranNomor = '';

    /**
     * @return array<string, mixed>
     */
    protected function uploadRules(): array
    {
        return [
            'buktiPembayaran' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    protected function pastikanBolehBayar(): void
    {
        abort_unless(auth()->user()?->can('bayar tagihan'), 403);
    }

    public function bukaFormUpload(int $id): void
    {
        $this->pastikanBolehBayar();
        $tagihan = Tagihan::temukanDapatDiunggahOleh($id, (int) auth()->id());

        $this->uploadingTagihanId = $tagihan->id;
        $this->uploadingTagihanNomor = $tagihan->nomor_tagihan;
        $this->uploadingTagihanJumlah = (float) $tagihan->jumlah;
        $this->reset('buktiPembayaran');
        $this->resetValidation();
    }

    public function batalUpload(): void
    {
        $this->pastikanBolehBayar();

        $this->reset('uploadingTagihanId', 'uploadingTagihanNomor', 'uploadingTagihanJumlah', 'buktiPembayaran');
        $this->resetValidation();
    }

    public function unggahBukti(): void
    {
        $this->pastikanBolehBayar();
        abort_if($this->uploadingTagihanId === null, 404);

        $data = $this->validate($this->uploadRules());
        $tagihan = Tagihan::temukanDapatDiunggahOleh($this->uploadingTagihanId, (int) auth()->id());
        $path = $data['buktiPembayaran']->store('pembayaran-bukti', 'local');

        Pembayaran::ajukanUntukTagihan($tagihan, (int) auth()->id(), $path);

        $this->batalUpload();
        session()->flash('sukses', 'Bukti pembayaran berhasil diunggah.');
    }

    public function bukaKonfirmasiHapusPembayaran(int $id): void
    {
        $this->pastikanBolehBayar();
        $pembayaran = Pembayaran::temukanDapatDihapusOleh($id, (int) auth()->id());

        $this->deletingPembayaranId = $pembayaran->id;
        $this->deletingPembayaranNomor = $pembayaran->tagihan->nomor_tagihan;
    }

    public function batalHapusPembayaran(): void
    {
        $this->pastikanBolehBayar();

        $this->reset('deletingPembayaranId', 'deletingPembayaranNomor');
    }

    public function hapusPembayaran(): void
    {
        $this->pastikanBolehBayar();
        abort_if($this->deletingPembayaranId === null, 404);

        $pembayaran = Pembayaran::temukanDapatDihapusOleh($this->deletingPembayaranId, (int) auth()->id());
        $pembayaran->hapusBukti();

        $this->reset('deletingPembayaranId', 'deletingPembayaranNomor');
        session()->flash('sukses', 'Bukti pembayaran berhasil dihapus.');
    }

    public function render(): View
    {
        $orangTuaId = (int) auth()->id();
        Pendaftaran::terbitkanPerpanjanganYangHabis($orangTuaId);

        return view('livewire.orang-tua.tagihan-index', [
            'rekening' => config('titipanak.rekening_pembayaran'),
            'tagihan' => Tagihan::daftarUntukOrangTua($orangTuaId),
        ]);
    }
}
