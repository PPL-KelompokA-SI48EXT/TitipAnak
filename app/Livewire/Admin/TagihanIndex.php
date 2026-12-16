<?php

namespace App\Livewire\Admin;

use App\Models\Pendaftaran;
use App\Models\Tagihan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tagihan')]
class TagihanIndex extends Component
{
    public ?int $penerbitanId = null;

    public string $penerbitanNama = '';

    public ?int $editingTagihanId = null;

    public string $editJumlah = '';

    public ?int $deletingTagihanId = null;

    public string $deletingTagihanNomor = '';

    public string $cariTagihan = '';

    #[On('pembayaran-diperbarui')]
    public function segarkanDaftar(): void
    {
        // Re-render daftar tagihan dan pendaftaran saat status pembayaran diperbarui child component.
    }

    protected function pastikanBolehKelola(): void
    {
        abort_unless(auth()->user()?->can('kelola tagihan'), 403);
    }

    /**
     * @return array<string, mixed>
     */
    protected function editRules(): array
    {
        return [
            'editJumlah' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999.99'],
        ];
    }

    public function mulaiEditTagihan(int $id): void
    {
        $this->pastikanBolehKelola();
        $tagihan = Tagihan::temukanBelumLunas($id);

        $this->editingTagihanId = $tagihan->id;
        $this->editJumlah = number_format((float) $tagihan->jumlah, 2, '.', '');
    }

    public function batalEditTagihan(): void
    {
        $this->pastikanBolehKelola();

        $this->reset('editingTagihanId', 'editJumlah');
        $this->resetValidation('editJumlah');
    }

    public function simpanEditTagihan(): void
    {
        $this->pastikanBolehKelola();
        abort_if($this->editingTagihanId === null, 404);

        $data = $this->validate($this->editRules());
        Tagihan::temukanBelumLunas($this->editingTagihanId)->update(['jumlah' => $data['editJumlah']]);

        $this->batalEditTagihan();
        session()->flash('sukses', 'Nominal tagihan berhasil diperbarui.');
    }

    public function bukaKonfirmasiHapusTagihan(int $id): void
    {
        $this->pastikanBolehKelola();
        $tagihan = Tagihan::temukanDapatDihapus($id);

        $this->deletingTagihanId = $tagihan->id;
        $this->deletingTagihanNomor = $tagihan->nomor_tagihan;
    }

    public function batalHapusTagihan(): void
    {
        $this->pastikanBolehKelola();

        $this->reset('deletingTagihanId', 'deletingTagihanNomor');
    }

    public function hapusTagihan(): void
    {
        $this->pastikanBolehKelola();
        abort_if($this->deletingTagihanId === null, 404);

        Tagihan::temukanDapatDihapus($this->deletingTagihanId)->delete();

        $this->reset('deletingTagihanId', 'deletingTagihanNomor');
        session()->flash('sukses', 'Tagihan berhasil dihapus.');
    }

    public function bukaKonfirmasiPenerbitan(int $id): void
    {
        $this->pastikanBolehKelola();
        $pendaftaran = Pendaftaran::temukanDisetujuiUntukTagihan($id);

        $this->penerbitanId = $pendaftaran->id;
        $this->penerbitanNama = $pendaftaran->nama_orang_tua;
    }

    public function batalPenerbitan(): void
    {
        $this->pastikanBolehKelola();

        $this->reset('penerbitanId', 'penerbitanNama');
    }

    public function terbitkan(): void
    {
        $this->pastikanBolehKelola();
        abort_if($this->penerbitanId === null, 404);

        $pendaftaran = Pendaftaran::temukanDisetujuiUntukTagihan($this->penerbitanId);

        Tagihan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'nomor_tagihan' => Tagihan::buatNomorBaru(),
            'jumlah' => $pendaftaran->harga,
            'status' => 'belum_lunas',
            'diterbitkan_pada' => now(),
            'jatuh_tempo' => today()->addDays(10),
        ]);

        $this->reset('penerbitanId', 'penerbitanNama');
        session()->flash('sukses', 'Tagihan berhasil diterbitkan.');
    }

    public function render(): View
    {
        $this->pastikanBolehKelola();

        return view('livewire.admin.tagihan-index', [
            'pendaftaran' => Pendaftaran::daftarDisetujuiUntukTagihan(),
            'tagihan' => Tagihan::daftarUntukAdmin($this->cariTagihan),
        ]);
    }
}
