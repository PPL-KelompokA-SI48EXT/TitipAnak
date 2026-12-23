<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['pendaftaran_id', 'orang_tua_id', 'kelompok_usia_id', 'nama_lengkap', 'tanggal_lahir', 'jenis_kelamin', 'status'])]
class Anak extends Model
{
    use SoftDeletes;

    protected $table = 'anak';

    /** Kode jenis kelamin dan label yang ditampilkan ke pengguna. */
    public const JENIS_KELAMIN = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    /** Status anak dan label yang ditampilkan ke pengguna. */
    public const STATUS = [
        'menunggu' => 'Menunggu',
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function orangTua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'orang_tua_id');
    }

    /** Anak aktif di kelompok usia yang dipegang pengasuh pada tanggal itu (berdasarkan shift hari itu). */
    public function scopeDiasuhOleh(Builder $query, User $pengasuh, CarbonInterface $tanggal): void
    {
        $query->where('status', 'aktif')->whereIn(
            'kelompok_usia_id',
            JadwalShift::query()->untukPetugasPadaTanggal($pengasuh, $tanggal)->select('kelompok_usia_id')
        );
    }

    /** Anak aktif milik seorang orang tua. */
    public function scopeAktifDariOrangTua(Builder $query, User $orangTua): void
    {
        $query->where('orang_tua_id', $orangTua->id)->where('status', 'aktif');
    }

    public function kehadiran(): HasMany
    {
        return $this->hasMany(Kehadiran::class);
    }

    public function penjemputTerdaftar(): HasMany
    {
        return $this->hasMany(PenjemputTerdaftar::class);
    }

    public function izinPenjemputan(): HasMany
    {
        return $this->hasMany(IzinPenjemputan::class);
    }

    public function kelompokUsia(): BelongsTo
    {
        return $this->belongsTo(KelompokUsia::class);
    }

    public function catatanKesehatan(): HasOne
    {
        return $this->hasOne(CatatanKesehatan::class);
    }

    public function labelJenisKelamin(): string
    {
        return self::JENIS_KELAMIN[$this->jenis_kelamin] ?? $this->jenis_kelamin;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Usia anak dalam tahun dan bulan (mis. "2 tahun 10 bulan", "8 bulan", atau "< 1 bulan"). */
    public function usiaLabel(): ?string
    {
        if ($this->tanggal_lahir === null) {
            return null;
        }

        $bulan = (int) floor($this->tanggal_lahir->diffInMonths(now()));

        if ($bulan < 1) {
            return '< 1 bulan';
        }

        return $bulan >= 12
            ? intdiv($bulan, 12).' tahun'.($bulan % 12 ? ' '.($bulan % 12).' bulan' : '')
            : $bulan.' bulan';
    }

    public function laporanHarian(): HasMany
    {
        return $this->hasMany(LaporanHarian::class);
    }

    public function laporanInsiden(): HasMany
    {
        return $this->hasMany(LaporanInsiden::class);
    }

    public function laporanPerkembangan(): HasMany
    {
        return $this->hasMany(LaporanPerkembangan::class);
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'pendaftaran_id', 'pendaftaran_id');
    }

    /** Memeriksa apakah anak sudah punya catatan operasional atau tagihan aktif. */
    public function memilikiRiwayatOperasional(): bool
    {
        $cek = [
            'kehadiran_exists' => fn () => $this->kehadiran()->exists(),
            'laporan_harian_exists' => fn () => $this->laporanHarian()->exists(),
            'laporan_insiden_exists' => fn () => $this->laporanInsiden()->exists(),
            'laporan_perkembangan_exists' => fn () => $this->laporanPerkembangan()->exists(),
            'izin_penjemputan_exists' => fn () => $this->izinPenjemputan()->exists(),
            'tagihan_exists' => fn () => $this->tagihan()->exists(),
        ];

        foreach ($cek as $atribut => $query) {
            if (array_key_exists($atribut, $this->attributes)) {
                if ((bool) $this->attributes[$atribut]) {
                    return true;
                }
            } elseif ($query()) {
                return true;
            }
        }

        return false;
    }

    /**
     * PBI-12e: Admin hanya boleh menghapus data anak yang salah input atau tidak jadi mendaftar
     * (belum aktif, pendaftarannya belum disetujui, dan belum punya riwayat operasional/tagihan).
     */
    public function alasanTidakBisaDihapus(): ?string
    {
        if ($this->status === 'aktif') {
            return 'Data anak yang berstatus Aktif tidak dapat dihapus. Ubah status menjadi Nonaktif jika anak sudah tidak mengikuti layanan.';
        }

        $statusPendaftaran = $this->relationLoaded('pendaftaran')
            ? $this->pendaftaran?->status
            : $this->pendaftaran()->value('status');

        if ($statusPendaftaran === 'disetujui') {
            return 'Data anak dengan pendaftaran yang sudah Disetujui tidak dapat dihapus. Gunakan status Nonaktif jika anak sudah tidak mengikuti layanan.';
        }

        if ($this->memilikiRiwayatOperasional()) {
            return 'Data anak tidak dapat dihapus karena sudah memiliki riwayat tagihan, kehadiran, izin penjemputan, atau laporan.';
        }

        return null;
    }

    /** PBI-12e: true jika data anak boleh dihapus oleh Admin. */
    public function bisaDihapus(): bool
    {
        return $this->alasanTidakBisaDihapus() === null;
    }

    /**
     * PBI-12e: soft delete data anak beserta pendaftaran terkait dalam satu transaksi (NFR-06).
     * Urutan kunci (anak lalu pendaftaran) disamakan dengan Pendaftaran::setujui() agar bebas deadlock.
     *
     * @return ?string null jika berhasil, atau pesan galat Bahasa Indonesia jika ditolak.
     */
    public function hapusOlehAdmin(): ?string
    {
        return DB::transaction(function (): ?string {
            $anak = static::query()
                ->whereKey($this->getKey())
                ->lockForUpdate()
                ->first();

            if ($anak === null) {
                return 'Data anak sudah tidak ada atau sudah dihapus sebelumnya.';
            }

            $pendaftaran = Pendaftaran::query()
                ->whereKey($anak->pendaftaran_id)
                ->lockForUpdate()
                ->first();

            $anak->setRelation('pendaftaran', $pendaftaran);

            $alasan = $anak->alasanTidakBisaDihapus();
            if ($alasan !== null) {
                return $alasan;
            }

            $anak->delete();

            if ($pendaftaran !== null) {
                $pendaftaran->delete();
            }

            return null;
        });
    }

    /**
     * Aktifkan anak saat pendaftaran disetujui dan tetapkan kelompok usia bila belum dipilih.
     */
    public function aktifkanUntukPendaftaran(?int $preferensiKelompokId = null): void
    {
        $kelompokUsiaId = $this->kelompok_usia_id ?? $this->pilihKelompokUsiaTersedia($preferensiKelompokId);

        $update = ['status' => 'aktif'];
        if ($kelompokUsiaId !== null) {
            $update['kelompok_usia_id'] = $kelompokUsiaId;
        }

        $this->update($update);
    }

    /**
     * Pilih kelompok usia yang masih memiliki kuota berdasarkan preferensi paket atau usia anak.
     */
    public function pilihKelompokUsiaTersedia(?int $preferensiKelompokId = null): ?int
    {
        if ($preferensiKelompokId !== null) {
            $kelompokPaket = KelompokUsia::query()->withCount('anak')->find($preferensiKelompokId);
            if ($kelompokPaket !== null && $kelompokPaket->anak_count < $kelompokPaket->kapasitas) {
                return $kelompokPaket->id;
            }
        }

        if ($this->tanggal_lahir === null) {
            return null;
        }

        $usiaBulan = (int) floor($this->tanggal_lahir->diffInMonths(now()));

        return KelompokUsia::query()
            ->withCount('anak')
            ->orderBy('usia_min_bulan')
            ->get()
            ->first(fn (KelompokUsia $k) => $usiaBulan >= $k->usia_min_bulan
                && $usiaBulan <= $k->usia_maks_bulan
                && $k->anak_count < $k->kapasitas)
            ?->id;
    }
}
