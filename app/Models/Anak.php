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
            JadwalShift::query()->milik($pengasuh)->padaTanggal($tanggal)->select('kelompok_usia_id')
        );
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
}
