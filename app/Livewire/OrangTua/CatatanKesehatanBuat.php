<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use App\Models\CatatanKesehatan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-13a: Orang tua mengisi catatan kesehatan anak (riwayat medis, alergi,
 * pantangan makanan, dan catatan tambahan) agar pendaftaran lengkap dan pengasuh
 * mengetahui kebutuhan perawatan anak. Penyimpanan otomatis memicu
 * KelengkapanPendaftaranObserver untuk mengecek kelengkapan pendaftaran Draft.
 */
#[Title('Isi Catatan Kesehatan')]
class CatatanKesehatanBuat extends Component
{
    #[Locked]
    public int $anakId;

    /** Konteks halaman asal ('pendaftaran' jika dibuka dari Status Pendaftaran). */
    #[Locked]
    public string $dari = '';

    public string $riwayat_medis = '';

    public string $alergi = '';

    public string $pantangan_makanan = '';

    public string $catatan = '';

    /** Konfirmasi bahwa anak tidak memiliki riwayat medis, alergi, maupun pantangan khusus. */
    public bool $tidak_ada_kondisi_khusus = false;

    public function mount(int $anak): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $model = $this->anakMilikSendiri($anak);

        $this->anakId = $model->id;

        $asal = request()->query('dari');
        $this->dari = in_array($asal, ['pendaftaran', 'catatan-kesehatan', 'catatan-kesehatan-detail'], true)
            ? $asal
            : '';

        if ($model->catatanKesehatan !== null) {
            $this->redirect($this->tujuanKembali($model));
        }
    }

    /**
     * @return Builder<Anak>
     */
    protected function queryAnakMilikSendiri(): Builder
    {
        return Anak::query()
            ->where('orang_tua_id', auth()->id())
            ->with([
                'pendaftaran:id,paket_layanan_id,status',
                'pendaftaran.paketLayanan:id,nama',
                'catatanKesehatan:id,anak_id',
            ]);
    }

    /** Anak milik orang tua lain atau yang sudah terhapus diperlakukan seolah tidak ada (NFR-03). */
    protected function anakMilikSendiri(int $id): Anak
    {
        return $this->queryAnakMilikSendiri()->findOrFail($id);
    }

    protected function anakMilikSendiriOpsional(int $id): ?Anak
    {
        return $this->queryAnakMilikSendiri()->find($id);
    }

    /** Kembali ke Status Pendaftaran jika dibuka dari sana dan pengguna berhak melihatnya. */
    protected function kembaliKePendaftaran(Anak $anak): bool
    {
        return $this->dari === 'pendaftaran'
            && $anak->pendaftaran !== null
            && auth()->user()?->can('kelola pendaftaran sendiri');
    }

    protected function tujuanKembali(Anak $anak): string
    {
        if ($this->kembaliKePendaftaran($anak)) {
            return route('orang-tua.pendaftaran.detail', $anak->pendaftaran);
        }

        if ($this->dari === 'catatan-kesehatan') {
            return route('orang-tua.catatan-kesehatan.index');
        }

        if ($this->dari === 'catatan-kesehatan-detail') {
            return route('orang-tua.catatan-kesehatan.detail', $anak);
        }

        return route('orang-tua.anak.detail', $anak);
    }

    protected function labelKembali(Anak $anak): string
    {
        if ($this->kembaliKePendaftaran($anak)) {
            return 'Kembali ke Status Pendaftaran';
        }

        if (in_array($this->dari, ['catatan-kesehatan', 'catatan-kesehatan-detail'], true)) {
            return 'Kembali ke Catatan Kesehatan';
        }

        return 'Kembali ke Detail Data Anak';
    }

    /**
     * @return array<string, mixed>
     */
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
            'tidak_ada_kondisi_khusus' => $semuaKosong ? ['accepted'] : ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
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
            'tidak_ada_kondisi_khusus.boolean' => 'Pilihan konfirmasi tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'riwayat_medis' => 'riwayat medis',
            'alergi' => 'alergi',
            'pantangan_makanan' => 'pantangan makanan',
            'catatan' => 'catatan lain',
            'tidak_ada_kondisi_khusus' => 'konfirmasi kondisi kesehatan',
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

        $anak = $this->anakMilikSendiriOpsional($this->anakId);

        if ($anak === null) {
            $this->anakHilang();

            return;
        }

        $statusSebelum = $anak->pendaftaran?->status;
        $hilang = false;
        $sudahAda = false;

        DB::transaction(function () use ($data, &$hilang, &$sudahAda): void {
            $terkunci = Anak::query()
                ->whereKey($this->anakId)
                ->where('orang_tua_id', auth()->id())
                ->lockForUpdate()
                ->first();

            if ($terkunci === null) {
                $hilang = true;

                return;
            }

            if (CatatanKesehatan::where('anak_id', $terkunci->id)->exists()) {
                $sudahAda = true;

                return;
            }

            CatatanKesehatan::create([
                'anak_id' => $terkunci->id,
                'riwayat_medis' => $this->nilaiAtauNull($data['riwayat_medis'] ?? null),
                'alergi' => $this->nilaiAtauNull($data['alergi'] ?? null),
                'pantangan_makanan' => $this->nilaiAtauNull($data['pantangan_makanan'] ?? null),
                'catatan' => $this->nilaiAtauNull($data['catatan'] ?? null),
            ]);
        });

        if ($hilang) {
            $this->anakHilang();

            return;
        }

        if ($sudahAda) {
            $this->addError('riwayat_medis', 'Catatan kesehatan untuk anak ini sudah diisi sebelumnya.');

            return;
        }

        $otomatisDiajukan = $statusSebelum === 'draft'
            && $anak->pendaftaran?->fresh()?->status === 'menunggu_verifikasi';

        $pesan = $otomatisDiajukan
            ? "Catatan kesehatan {$anak->nama_lengkap} berhasil disimpan. Seluruh kelengkapan sudah terpenuhi sehingga pendaftaran otomatis diajukan ke Admin."
            : "Catatan kesehatan {$anak->nama_lengkap} berhasil disimpan.";

        session()->flash('sukses', $pesan);

        $this->redirect($this->tujuanKembali($anak));
    }

    /** Anak dihapus saat form masih terbuka: kembali ke daftar dengan pesan, bukan error. */
    protected function anakHilang(): void
    {
        session()->flash('galat', 'Data anak ini sudah tidak tersedia, catatan kesehatan tidak disimpan.');
        $this->redirectRoute('orang-tua.anak.index');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $anak = $this->anakMilikSendiriOpsional($this->anakId);

        if ($anak === null) {
            $this->anakHilang();

            return view('livewire.kosong');
        }

        return view('livewire.orang-tua.catatan-kesehatan-buat', [
            'anak' => $anak,
            'maksKarakter' => CatatanKesehatan::MAKS_KARAKTER,
            'pendaftaranDraft' => $anak->pendaftaran?->status === 'draft',
            'kembaliUrl' => $this->tujuanKembali($anak),
            'kembaliLabel' => $this->labelKembali($anak),
        ]);
    }
}
