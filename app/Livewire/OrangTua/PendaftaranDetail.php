<?php

namespace App\Livewire\OrangTua;

use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * PBI-11b: Orang tua melihat status pendaftarannya (Draft, Menunggu Verifikasi, Disetujui)
 * agar tahu sudah sampai tahap mana.
 * PBI-11c: Pendaftaran yang masih Draft bisa dihapus dari halaman ini.
 * PBI-11d: Selama Draft, halaman ini menampilkan data apa saja yang belum lengkap.
 */
#[Title('Status Pendaftaran')]
class PendaftaranDetail extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $pendaftaranId;

    /** Dialog konfirmasi hapus sedang terbuka. */
    public bool $konfirmasiHapusTerbuka = false;

    /** Modal tambah penjemput langsung dari halaman detail pendaftaran. */
    public bool $modalPenjemputTerbuka = false;

    public string $penjemput_nama_lengkap = '';

    public string $penjemput_hubungan = '';

    public string $penjemput_no_hp = '';

    public $penjemput_foto_identitas = null;

    public function mount(int $pendaftaran): void
    {
        // Pendaftaran milik orang tua lain diperlakukan seolah tidak ada.
        $this->pendaftaranId = $this->pendaftaranMilikSendiri($pendaftaran)->id;
    }

    protected function pendaftaranMilikSendiri(int $id): Pendaftaran
    {
        return Pendaftaran::query()
            ->where('orang_tua_id', auth()->id())
            ->with([
                'paketLayanan:id,nama,harga',
                'anak:id,pendaftaran_id,kelompok_usia_id,nama_lengkap,tanggal_lahir,jenis_kelamin',
                'anak.kelompokUsia:id,nama',
                'anak.catatanKesehatan:id,anak_id',
            ])
            ->findOrFail($id);
    }

    public function konfirmasiHapus(): void
    {
        abort_unless(auth()->user()?->can('kelola pendaftaran sendiri'), 403);
        abort_unless($this->pendaftaranMilikSendiri($this->pendaftaranId)->bisaDihapus(), 404);

        $this->konfirmasiHapusTerbuka = true;
    }

    public function batalHapus(): void
    {
        $this->konfirmasiHapusTerbuka = false;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola pendaftaran sendiri'), 403);

        // Dicek ulang: status bisa saja sudah berubah sejak dialog dibuka.
        $pendaftaran = $this->pendaftaranMilikSendiri($this->pendaftaranId);
        abort_unless($pendaftaran->bisaDihapus(), 404);

        $pendaftaran->hapusDraft();

        session()->flash('sukses', 'Pendaftaran Draft berhasil dihapus.');

        $this->redirectRoute('orang-tua.pendaftaran.index');
    }

    protected function pendaftaranSiapTambahPenjemput(): Pendaftaran
    {
        $pendaftaran = $this->pendaftaranMilikSendiri($this->pendaftaranId);
        abort_unless($pendaftaran->status === 'draft' && $pendaftaran->anak !== null, 404);

        return $pendaftaran;
    }

    public function bukaModalPenjemput(): void
    {
        abort_unless(auth()->user()?->can('kelola penjemput'), 403);
        $this->pendaftaranSiapTambahPenjemput();

        $this->reset('penjemput_nama_lengkap', 'penjemput_hubungan', 'penjemput_no_hp', 'penjemput_foto_identitas');
        $this->resetErrorBag();
        $this->modalPenjemputTerbuka = true;
    }

    public function tutupModalPenjemput(): void
    {
        $this->reset('penjemput_nama_lengkap', 'penjemput_hubungan', 'penjemput_no_hp', 'penjemput_foto_identitas', 'modalPenjemputTerbuka');
        $this->resetErrorBag();
    }

    public function simpanPenjemput(): void
    {
        abort_unless(auth()->user()?->can('kelola penjemput'), 403);
        $pendaftaran = $this->pendaftaranSiapTambahPenjemput();

        $data = $this->validate(
            [
                'penjemput_nama_lengkap' => ['required', 'string', 'max:100'],
                'penjemput_hubungan' => ['required', 'string', 'max:50'],
                'penjemput_no_hp' => ['required', 'string', 'max:20'],
                'penjemput_foto_identitas' => ['required', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
            ],
            [],
            [
                'penjemput_nama_lengkap' => 'nama lengkap',
                'penjemput_hubungan' => 'hubungan',
                'penjemput_no_hp' => 'nomor HP',
                'penjemput_foto_identitas' => 'foto identitas',
            ]
        );

        $path = $this->penjemput_foto_identitas->store('penjemput-identitas', 'local');

        PenjemputTerdaftar::create([
            'anak_id' => $pendaftaran->anak->id,
            'nama_lengkap' => $data['penjemput_nama_lengkap'],
            'hubungan' => $data['penjemput_hubungan'],
            'no_hp' => $data['penjemput_no_hp'],
            'path_foto_identitas' => $path,
            'aktif' => true,
        ]);

        $this->tutupModalPenjemput();
        session()->flash('sukses', 'Penjemput berhasil ditambahkan.');
    }

    public function render(): View
    {
        $pendaftaran = $this->pendaftaranMilikSendiri($this->pendaftaranId);
        $tagihanAktif = $pendaftaran->tagihan()
            ->where('status', 'belum_lunas')
            ->latest('id')
            ->first();

        return view('livewire.orang-tua.pendaftaran-detail', [
            'pendaftaran' => $pendaftaran,
            'tagihanAktif' => $tagihanAktif,
            'rekening' => config('titipanak.rekening_pembayaran'),
            // PBI-11d: daftar syarat yang harus lengkap sebelum diajukan. Hanya relevan selama Draft.
            'kelengkapan' => $pendaftaran->status === 'draft' ? $pendaftaran->kelengkapan() : null,
        ]);
    }
}
