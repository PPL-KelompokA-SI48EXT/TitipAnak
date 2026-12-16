<?php

namespace App\Livewire\Admin;

use App\Models\Pembayaran;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranMasuk extends Component
{
    public string $filterPembayaran = '';

    public ?int $viewingPembayaranId = null;

    public ?int $verifyingPembayaranId = null;

    public string $verifyingNomorTagihan = '';

    public float $verifyingJumlah = 0;

    public string $verifyingCatatan = '';

    public ?int $rejectingPembayaranId = null;

    public string $rejectingNomorTagihan = '';

    public string $rejectingCatatan = '';

    protected function pastikanBolehVerifikasi(): void
    {
        abort_unless(auth()->user()?->can('kelola tagihan') || auth()->user()?->can('verifikasi pembayaran'), 403);
    }

    public function lihatBukti(int $id): void
    {
        $this->pastikanBolehVerifikasi();
        Pembayaran::temukanValidUntukAdmin($id);

        $this->viewingPembayaranId = $id;
    }

    public function tutupLihatBukti(): void
    {
        $this->pastikanBolehVerifikasi();

        $this->reset('viewingPembayaranId');
    }

    public function unduhBukti(int $id): StreamedResponse
    {
        $this->pastikanBolehVerifikasi();

        return Pembayaran::temukanValidUntukAdmin($id)->unduhBukti();
    }

    public function bukaKonfirmasiVerifikasi(int $id): void
    {
        $this->pastikanBolehVerifikasi();
        $pembayaran = Pembayaran::temukanMenungguUntukAdmin($id);

        $this->verifyingPembayaranId = $pembayaran->id;
        $this->verifyingNomorTagihan = $pembayaran->tagihan->nomor_tagihan;
        $this->verifyingJumlah = (float) $pembayaran->jumlah;
        $this->verifyingCatatan = '';
        $this->reset('viewingPembayaranId');
    }

    public function batalVerifikasi(): void
    {
        $this->pastikanBolehVerifikasi();

        $this->reset('verifyingPembayaranId', 'verifyingNomorTagihan', 'verifyingJumlah', 'verifyingCatatan');
    }

    public function verifikasiPembayaran(): void
    {
        $this->pastikanBolehVerifikasi();
        abort_if($this->verifyingPembayaranId === null, 404);

        $pembayaran = Pembayaran::temukanMenungguUntukAdmin($this->verifyingPembayaranId);
        $pembayaran->verifikasiOleh((int) auth()->id(), $this->verifyingCatatan);

        $this->batalVerifikasi();
        $this->dispatch('pembayaran-diperbarui');
        session()->flash('sukses', 'Pembayaran berhasil diverifikasi. Status tagihan otomatis menjadi Lunas.');
    }

    public function bukaKonfirmasiTolak(int $id): void
    {
        $this->pastikanBolehVerifikasi();
        $pembayaran = Pembayaran::temukanMenungguUntukAdmin($id);

        $this->rejectingPembayaranId = $pembayaran->id;
        $this->rejectingNomorTagihan = $pembayaran->tagihan->nomor_tagihan;
        $this->rejectingCatatan = '';
        $this->resetValidation('rejectingCatatan');
        $this->reset('viewingPembayaranId');
    }

    public function batalTolak(): void
    {
        $this->pastikanBolehVerifikasi();

        $this->reset('rejectingPembayaranId', 'rejectingNomorTagihan', 'rejectingCatatan');
        $this->resetValidation('rejectingCatatan');
    }

    public function tolakPembayaran(): void
    {
        $this->pastikanBolehVerifikasi();
        abort_if($this->rejectingPembayaranId === null, 404);

        $this->validate([
            'rejectingCatatan' => ['required', 'string', 'max:500'],
        ], [
            'rejectingCatatan.required' => 'Alasan penolakan wajib diisi.',
            'rejectingCatatan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $pembayaran = Pembayaran::temukanMenungguUntukAdmin($this->rejectingPembayaranId);
        $pembayaran->tolakOleh((int) auth()->id(), $this->rejectingCatatan);

        $this->batalTolak();
        $this->dispatch('pembayaran-diperbarui');
        session()->flash('sukses', 'Pembayaran ditolak. Orang tua dapat mengunggah bukti pembayaran baru.');
    }

    public function render(): View
    {
        $this->pastikanBolehVerifikasi();

        return view('livewire.admin.pembayaran-masuk', [
            'daftarPembayaran' => Pembayaran::daftarUntukAdmin($this->filterPembayaran),
            'detailPembayaran' => $this->viewingPembayaranId
                ? Pembayaran::detailUntukAdmin($this->viewingPembayaranId)
                : null,
        ]);
    }
}
