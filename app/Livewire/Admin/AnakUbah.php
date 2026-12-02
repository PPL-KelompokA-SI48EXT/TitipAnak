<?php

namespace App\Livewire\Admin;

use App\Models\Anak;
use App\Models\KelompokUsia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * PBI-12d: Admin mengubah data anak (nama lengkap, tanggal lahir, jenis kelamin,
 * kelompok usia, serta status aktif/nonaktif setelah pendaftaran disetujui),
 * termasuk saat proses verifikasi pendaftaran.
 */
#[Title('Ubah Data Anak')]
class AnakUbah extends Component
{
    /** Status keaktifan yang bisa diubah Admin untuk anak dengan pendaftaran disetujui. */
    public const STATUS_DISETUJUI = ['aktif', 'nonaktif'];

    #[Locked]
    public int $anakId;

    /** Konteks halaman asal ('pendaftaran' jika dibuka dari Periksa Pendaftaran). */
    #[Locked]
    public string $dari = '';

    public string $nama_lengkap = '';

    public string $tanggal_lahir = '';

    public string $jenis_kelamin = '';

    public string $kelompok_usia_id = '';

    public string $status = '';

    public function mount(int $anak): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $model = $this->cariAnakAtauGagal($anak);

        $this->anakId = $model->id;
        $this->dari = request()->query('dari') === 'pendaftaran' ? 'pendaftaran' : '';
        $this->nama_lengkap = $model->nama_lengkap;
        $this->tanggal_lahir = $model->tanggal_lahir?->toDateString() ?? '';
        $this->jenis_kelamin = $model->jenis_kelamin;
        $this->kelompok_usia_id = $model->kelompok_usia_id !== null ? (string) $model->kelompok_usia_id : '';
        $this->status = $model->status;
    }

    protected function cariAnakAtauGagal(int $id): Anak
    {
        return $this->queryAnak()->findOrFail($id);
    }

    protected function cariAnak(int $id): ?Anak
    {
        return $this->queryAnak()->find($id);
    }

    /**
     * @return Builder<Anak>
     */
    protected function queryAnak(): Builder
    {
        return Anak::query()->with([
            'orangTua:id,nama,email',
            'kelompokUsia:id,nama,usia_min_bulan,usia_maks_bulan',
            'pendaftaran:id,paket_layanan_id,status,diajukan_pada,diverifikasi_pada',
            'pendaftaran.paketLayanan:id,nama',
        ]);
    }

    /**
     * Semua kelompok usia beserta jumlah anak aktif di dalamnya.
     *
     * @return Collection<int, KelompokUsia>
     */
    protected function daftarKelompokUsia(): Collection
    {
        return KelompokUsia::query()
            ->withCount('anak')
            ->orderBy('usia_min_bulan')
            ->orderBy('nama')
            ->get(['id', 'nama', 'usia_min_bulan', 'usia_maks_bulan', 'kapasitas']);
    }

    /** Status anak hanya bisa diubah (aktif/nonaktif) bila pendaftaran sudah disetujui. */
    protected function bisaUbahStatus(Anak $anak): bool
    {
        return $anak->pendaftaran?->status === 'disetujui';
    }

    /** Kembali ke halaman Periksa Pendaftaran jika memang dibuka dari sana dan statusnya masuk. */
    protected function kembaliKePendaftaran(Anak $anak): bool
    {
        return $this->dari === 'pendaftaran'
            && $anak->pendaftaran !== null
            && in_array($anak->pendaftaran->status, PendaftaranIndex::STATUS_MASUK, true);
    }

    /** Usia dalam bulan penuh berdasarkan tanggal lahir yang sedang diisi (atau null jika belum valid). */
    protected function hitungUsiaBulan(?string $tanggal): ?int
    {
        if (! filled($tanggal)) {
            return null;
        }

        try {
            $lahir = Carbon::parse($tanggal)->startOfDay();
        } catch (Throwable) {
            return null;
        }

        if ($lahir->isFuture()) {
            return null;
        }

        return (int) floor($lahir->diffInMonths(now()));
    }

    /** Label usia ringkas dari jumlah bulan penuh. */
    protected function labelUsiaDariBulan(?int $bulan): ?string
    {
        if ($bulan === null) {
            return null;
        }

        if ($bulan < 1) {
            return '< 1 bulan';
        }

        return $bulan >= 12
            ? intdiv($bulan, 12).' tahun'.($bulan % 12 ? ' '.($bulan % 12).' bulan' : '')
            : $bulan.' bulan';
    }

    /**
     * Saran kelompok usia yang rentang usianya cocok dengan usia anak.
     *
     * @param  Collection<int, KelompokUsia>  $kelompokUsia
     */
    protected function saranKelompokUsia(?int $usiaBulan, Collection $kelompokUsia): ?KelompokUsia
    {
        if ($usiaBulan === null) {
            return null;
        }

        return $kelompokUsia->first(
            fn (KelompokUsia $kelompok) => $usiaBulan >= $kelompok->usia_min_bulan && $usiaBulan <= $kelompok->usia_maks_bulan
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function rulesFor(Anak $anak): array
    {
        $bisaUbahStatus = $this->bisaUbahStatus($anak);
        $statusEfektif = $bisaUbahStatus ? $this->status : $anak->status;

        $rules = [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(array_keys(Anak::JENIS_KELAMIN))],
            'kelompok_usia_id' => [
                $statusEfektif === 'aktif' ? 'required' : 'nullable',
                'integer',
                Rule::exists('kelompok_usia', 'id'),
            ],
        ];

        if ($bisaUbahStatus) {
            $rules['status'] = ['required', Rule::in(self::STATUS_DISETUJUI)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap anak wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap anak maksimal 100 karakter.',
            'tanggal_lahir.required' => 'Tanggal lahir anak wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin anak.',
            'jenis_kelamin.in' => 'Pilih jenis kelamin Laki-laki atau Perempuan.',
            'kelompok_usia_id.required' => 'Pilih kelompok usia anak terlebih dahulu.',
            'kelompok_usia_id.integer' => 'Pilih kelompok usia dari daftar.',
            'kelompok_usia_id.exists' => 'Kelompok usia yang dipilih tidak ditemukan.',
            'status.required' => 'Pilih status anak.',
            'status.in' => 'Status anak yang dipilih tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap anak',
            'tanggal_lahir' => 'tanggal lahir',
            'jenis_kelamin' => 'jenis kelamin',
            'kelompok_usia_id' => 'kelompok usia',
            'status' => 'status anak',
        ];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = $this->cariAnak($this->anakId);

        if ($anak === null) {
            $this->anakHilang();

            return;
        }

        $this->nama_lengkap = trim($this->nama_lengkap);

        $data = $this->validate($this->rulesFor($anak), $this->messages(), $this->validationAttributes());

        $bisaUbahStatus = $this->bisaUbahStatus($anak);
        $statusBaru = $bisaUbahStatus ? $data['status'] : $anak->status;
        $kelompokBaruId = filled($data['kelompok_usia_id'] ?? null) ? (int) $data['kelompok_usia_id'] : null;

        $galatKapasitas = null;
        $hilang = false;
        $namaKelompok = null;

        DB::transaction(function () use ($data, $statusBaru, $kelompokBaruId, &$galatKapasitas, &$hilang, &$namaKelompok): void {
            $terkunci = Anak::query()
                ->with('pendaftaran:id,status')
                ->whereKey($this->anakId)
                ->lockForUpdate()
                ->first();

            if ($terkunci === null) {
                $hilang = true;

                return;
            }

            $statusAkhir = $this->bisaUbahStatus($terkunci) ? $statusBaru : $terkunci->status;

            if ($kelompokBaruId !== null) {
                $kelompok = KelompokUsia::query()
                    ->whereKey($kelompokBaruId)
                    ->lockForUpdate()
                    ->first();

                if ($kelompok === null) {
                    $galatKapasitas = 'Kelompok usia yang dipilih tidak ditemukan.';

                    return;
                }

                $namaKelompok = $kelompok->nama;
                $pindahKelompok = $terkunci->kelompok_usia_id !== $kelompok->id;
                $diaktifkanKembali = $terkunci->status !== 'aktif' && $statusAkhir === 'aktif';

                if ($pindahKelompok || $diaktifkanKembali) {
                    $terisiLain = Anak::query()
                        ->where('kelompok_usia_id', $kelompok->id)
                        ->where('status', 'aktif')
                        ->whereKeyNot($terkunci->id)
                        ->count();

                    if ($terisiLain >= $kelompok->kapasitas) {
                        $galatKapasitas = "Kelompok {$kelompok->nama} sudah penuh ({$terisiLain} dari {$kelompok->kapasitas} anak). Pilih kelompok lain.";

                        return;
                    }
                }
            }

            $terkunci->update([
                'nama_lengkap' => $data['nama_lengkap'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'kelompok_usia_id' => $kelompokBaruId,
                'status' => $statusAkhir,
            ]);
        });

        if ($hilang) {
            $this->anakHilang();

            return;
        }

        if ($galatKapasitas !== null) {
            $this->addError('kelompok_usia_id', $galatKapasitas);

            return;
        }

        $anak->refresh()->load('pendaftaran:id,status');

        $pesan = $namaKelompok !== null
            ? "Data anak {$anak->nama_lengkap} berhasil diperbarui (kelompok usia: {$namaKelompok})."
            : "Data anak {$anak->nama_lengkap} berhasil diperbarui.";

        session()->flash('sukses', $pesan);

        if ($this->kembaliKePendaftaran($anak)) {
            $this->redirectRoute('admin.pendaftaran.detail', $anak->pendaftaran);

            return;
        }

        $this->redirectRoute('admin.anak.detail', $anak);
    }

    /** Anak dihapus saat form ini terbuka: kembali ke daftar dengan pesan, bukan halaman error. */
    protected function anakHilang(): void
    {
        session()->flash('galat', 'Data anak ini sudah dihapus, perubahan tidak disimpan.');
        $this->redirectRoute('admin.anak.index');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = $this->cariAnak($this->anakId);

        if ($anak === null) {
            $this->anakHilang();

            return view('livewire.kosong');
        }

        $kelompokUsia = $this->daftarKelompokUsia();
        $usiaBulan = $this->hitungUsiaBulan($this->tanggal_lahir);
        $saranKelompok = $this->saranKelompokUsia($usiaBulan, $kelompokUsia);
        $bisaUbahStatus = $this->bisaUbahStatus($anak);
        $statusEfektif = $bisaUbahStatus ? $this->status : $anak->status;
        $kembaliKePendaftaran = $this->kembaliKePendaftaran($anak);

        return view('livewire.admin.anak-ubah', [
            'anak' => $anak,
            'kelompokUsia' => $kelompokUsia,
            'jenisKelaminList' => Anak::JENIS_KELAMIN,
            'statusList' => collect(self::STATUS_DISETUJUI)
                ->mapWithKeys(fn (string $kode) => [$kode => Anak::STATUS[$kode]])
                ->all(),
            'bisaUbahStatus' => $bisaUbahStatus,
            'kelompokWajib' => $statusEfektif === 'aktif',
            'usiaLabel' => $this->labelUsiaDariBulan($usiaBulan),
            'saranKelompok' => $saranKelompok,
            'kembaliUrl' => $kembaliKePendaftaran
                ? route('admin.pendaftaran.detail', $anak->pendaftaran)
                : route('admin.anak.detail', $anak),
            'kembaliLabel' => $kembaliKePendaftaran
                ? 'Kembali ke Periksa Pendaftaran'
                : 'Kembali ke Detail Data Anak',
        ]);
    }
}
