<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use App\Models\CatatanKesehatan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ubah Catatan Kesehatan')]
class CatatanKesehatanUbah extends Component
{
    #[Locked]
    public int $anakId;

    #[Locked]
    public string $dari = '';

    public string $riwayat_medis = '';

    public string $alergi = '';

    public string $pantangan_makanan = '';

    public string $catatan = '';

    public bool $tidak_ada_kondisi_khusus = false;

    public function mount(int $anak): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $model = $this->anakMilikSendiri($anak);
        $catatan = $model->catatanKesehatan;
        $this->anakId = $model->id;

        if ($catatan === null) {
            $this->redirectRoute('orang-tua.catatan-kesehatan.buat', ['anak' => $model, 'dari' => 'catatan-kesehatan-detail']);

            return;
        }

        $asal = request()->query('dari');
        $this->dari = in_array($asal, ['anak', 'pendaftaran', 'catatan-kesehatan'], true) ? $asal : '';
        $this->riwayat_medis = $catatan->riwayat_medis ?? '';
        $this->alergi = $catatan->alergi ?? '';
        $this->pantangan_makanan = $catatan->pantangan_makanan ?? '';
        $this->catatan = $catatan->catatan ?? '';
        $this->tidak_ada_kondisi_khusus = $catatan->tanpaKondisiKhusus();
    }

    protected function anakMilikSendiri(int $id): Anak
    {
        return Anak::query()
            ->where('orang_tua_id', auth()->id())
            ->with(['pendaftaran:id,status', 'catatanKesehatan'])
            ->findOrFail($id);
    }

    protected function tujuanKembali(Anak $anak): string
    {
        if ($this->dari === 'pendaftaran' && $anak->pendaftaran && auth()->user()?->can('kelola pendaftaran sendiri')) {
            return route('orang-tua.pendaftaran.detail', $anak->pendaftaran);
        }

        if ($this->dari === 'anak') {
            return route('orang-tua.anak.detail', $anak);
        }

        if ($this->dari === 'catatan-kesehatan') {
            return route('orang-tua.catatan-kesehatan.index');
        }

        return route('orang-tua.catatan-kesehatan.detail', $anak);
    }

    protected function labelKembali(Anak $anak): string
    {
        if ($this->dari === 'pendaftaran' && $anak->pendaftaran && auth()->user()?->can('kelola pendaftaran sendiri')) {
            return 'Kembali ke Status Pendaftaran';
        }

        if ($this->dari === 'anak') {
            return 'Kembali ke Detail Data Anak';
        }

        return $this->dari === 'catatan-kesehatan'
            ? 'Kembali ke Catatan Kesehatan'
            : 'Kembali ke Detail Catatan Kesehatan';
    }

    protected function rules(): array
    {
        $maks = CatatanKesehatan::MAKS_KARAKTER;
        $semuaKosong = $this->riwayat_medis === ''
            && $this->alergi === ''
            && $this->pantangan_makanan === ''
            && $this->catatan === '';

        return [
            'riwayat_medis' => ['nullable', 'string', 'max:'.$maks],
            'alergi' => ['nullable', 'string', 'max:'.$maks],
            'pantangan_makanan' => ['nullable', 'string', 'max:'.$maks],
            'catatan' => ['nullable', 'string', 'max:'.$maks],
            'tidak_ada_kondisi_khusus' => $semuaKosong ? ['accepted'] : ['declined'],
        ];
    }

    protected function messages(): array
    {
        $maks = number_format(CatatanKesehatan::MAKS_KARAKTER, 0, ',', '.');

        return [
            'riwayat_medis.string' => 'Riwayat medis harus berupa teks.',
            'riwayat_medis.max' => "Riwayat medis maksimal {$maks} karakter.",
            'alergi.string' => 'Informasi alergi harus berupa teks.',
            'alergi.max' => "Informasi alergi maksimal {$maks} karakter.",
            'pantangan_makanan.string' => 'Pantangan makanan harus berupa teks.',
            'pantangan_makanan.max' => "Pantangan makanan maksimal {$maks} karakter.",
            'catatan.string' => 'Catatan lain harus berupa teks.',
            'catatan.max' => "Catatan lain maksimal {$maks} karakter.",
            'tidak_ada_kondisi_khusus.accepted' => 'Isi minimal satu informasi kesehatan anak, atau centang konfirmasi jika anak tidak memiliki kondisi khusus.',
            'tidak_ada_kondisi_khusus.declined' => 'Hapus centang konfirmasi bila mengisi informasi kesehatan anak.',
        ];
    }

    protected function nilaiAtauNull(?string $nilai): ?string
    {
        return filled($nilai) ? $nilai : null;
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $this->riwayat_medis = trim($this->riwayat_medis);
        $this->alergi = trim($this->alergi);
        $this->pantangan_makanan = trim($this->pantangan_makanan);
        $this->catatan = trim($this->catatan);

        $data = $this->validate();

        $anak = $this->anakMilikSendiri($this->anakId);
        $catatanHilang = false;

        DB::transaction(function () use ($data, &$catatanHilang): void {
            $terkunci = Anak::query()
                ->whereKey($this->anakId)
                ->where('orang_tua_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            $catatan = CatatanKesehatan::query()
                ->where('anak_id', $terkunci->id)
                ->lockForUpdate()
                ->first();

            if ($catatan === null) {
                $catatanHilang = true;

                return;
            }

            $catatan->update([
                'riwayat_medis' => $this->nilaiAtauNull($data['riwayat_medis'] ?? null),
                'alergi' => $this->nilaiAtauNull($data['alergi'] ?? null),
                'pantangan_makanan' => $this->nilaiAtauNull($data['pantangan_makanan'] ?? null),
                'catatan' => $this->nilaiAtauNull($data['catatan'] ?? null),
            ]);
        });

        if ($catatanHilang) {
            session()->flash('galat', 'Catatan kesehatan sudah tidak tersedia. Isi kembali catatan kesehatan anak.');
            $this->redirectRoute('orang-tua.catatan-kesehatan.buat', ['anak' => $anak, 'dari' => 'catatan-kesehatan-detail']);

            return;
        }

        session()->flash('sukses', "Catatan kesehatan {$anak->nama_lengkap} berhasil diperbarui.");
        $this->redirect($this->tujuanKembali($anak));
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $anak = $this->anakMilikSendiri($this->anakId);

        if ($anak->catatanKesehatan === null) {
            session()->flash('galat', 'Catatan kesehatan sudah tidak tersedia. Isi kembali catatan kesehatan anak.');
            $this->redirectRoute('orang-tua.catatan-kesehatan.buat', ['anak' => $anak, 'dari' => 'catatan-kesehatan-detail']);

            return view('livewire.kosong');
        }

        return view('livewire.orang-tua.catatan-kesehatan-ubah', [
            'anak' => $anak,
            'maksKarakter' => CatatanKesehatan::MAKS_KARAKTER,
            'kembaliUrl' => $this->tujuanKembali($anak),
            'kembaliLabel' => $this->labelKembali($anak),
        ]);
    }
}
