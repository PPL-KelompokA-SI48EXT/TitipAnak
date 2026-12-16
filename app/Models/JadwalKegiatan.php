<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kelompok_usia_id', 'nama_kegiatan', 'jenis_kegiatan', 'hari', 'jam_mulai', 'jam_selesai', 'catatan'])]
class JadwalKegiatan extends Model
{
    protected $table = 'jadwal_kegiatan';

    /** Jenis kegiatan yang dikenal sistem. */
    public const JENIS = [
        'makan' => 'Makan',
        'bermain' => 'Bermain',
        'belajar' => 'Belajar',
        'tidur' => 'Tidur',
        'lainnya' => 'Lainnya',
    ];

    public function kelompokUsia(): BelongsTo
    {
        return $this->belongsTo(KelompokUsia::class);
    }

    /** Kegiatan yang berlaku pada tanggal itu: khusus hari tersebut atau berlaku setiap hari (hari null). */
    public function scopePadaTanggal(Builder $query, CarbonInterface $tanggal): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('hari')->orWhere('hari', $tanggal->dayOfWeekIso));
    }

    /** Kegiatan milik kelompok usia tertentu. */
    public function scopeUntukKelompok(Builder $query, int $kelompokId): void
    {
        $query->where('kelompok_usia_id', $kelompokId);
    }

    /** Kegiatan yang berlaku pada hari itu (ISO 1-7) atau setiap hari (hari null). Tanpa $hari berarti tanpa batas. */
    public function scopePadaHari(Builder $query, ?int $hari): void
    {
        $query->when($hari !== null, fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('hari')->orWhere('hari', $hari)));
    }

    /**
     * Kegiatan yang jamnya bertabrakan dengan rentang [$mulai, $selesai).
     * Gabungkan dengan untukKelompok(), padaHari(), dan whereKeyNot() untuk membatasi kelompok, hari, atau mengecualikan satu kegiatan.
     */
    public function scopeBertabrakan(Builder $query, string $mulai, string $selesai): void
    {
        // Kolom time disimpan H:i:s; samakan format agar perbandingan teks akurat.
        $mulai = strlen($mulai) === 5 ? $mulai.':00' : $mulai;
        $selesai = strlen($selesai) === 5 ? $selesai.':00' : $selesai;

        $query->where('jam_mulai', '<', $selesai)->where('jam_selesai', '>', $mulai);
    }

    /**
     * Kegiatan harian untuk semua kelompok usia yang dipegang pengasuh pada tanggal itu
     * (berdasarkan shift hari itu), urut jam, dikelompokkan per kelompok usia.
     *
     * @return Collection<int, Collection<int, JadwalKegiatan>>
     */
    public static function harianUntukPengasuh(User $pengasuh, CarbonInterface $tanggal): Collection
    {
        $kelompokIds = JadwalShift::query()
            ->untukPetugasPadaTanggal($pengasuh, $tanggal)
            ->pluck('kelompok_usia_id')
            ->unique();

        if ($kelompokIds->isEmpty()) {
            return new Collection;
        }

        return static::query()
            ->whereIn('kelompok_usia_id', $kelompokIds)
            ->padaTanggal($tanggal)
            ->with('kelompokUsia:id,nama')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get()
            ->groupBy('kelompok_usia_id');
    }

    /**
     * Kegiatan yang berlaku pada tanggal itu untuk kelompok-kelompok usia tertentu, urut jam,
     * dikelompokkan per kelompok usia.
     *
     * @param  iterable<int>  $kelompokIds
     * @return Collection<int, Collection<int, JadwalKegiatan>>
     */
    public static function harianUntukKelompok(iterable $kelompokIds, CarbonInterface $tanggal): Collection
    {
        $ids = collect($kelompokIds)->unique()->values();

        if ($ids->isEmpty()) {
            return new Collection;
        }

        return static::query()
            ->whereIn('kelompok_usia_id', $ids)
            ->padaTanggal($tanggal)
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get()
            ->groupBy('kelompok_usia_id');
    }

    public function labelHari(): string
    {
        return $this->hari === null ? 'Setiap hari' : (JadwalShift::HARI[$this->hari] ?? (string) $this->hari);
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis_kegiatan] ?? ucfirst($this->jenis_kegiatan);
    }
}
