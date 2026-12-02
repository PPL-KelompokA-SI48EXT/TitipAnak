<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan kesehatan anak (satu per anak). Salah satu syarat kelengkapan pendaftaran. */
#[Fillable(['anak_id', 'riwayat_medis', 'alergi', 'pantangan_makanan', 'catatan'])]
class CatatanKesehatan extends Model
{
    /** Batas panjang maksimal setiap kolom teks catatan kesehatan. */
    public const MAKS_KARAKTER = 1000;

    /** Kolom informasi kesehatan anak dan label yang ditampilkan ke pengguna. */
    public const KOLOM_INFORMASI = [
        'riwayat_medis' => 'Riwayat medis',
        'alergi' => 'Alergi',
        'pantangan_makanan' => 'Pantangan makanan',
        'catatan' => 'Catatan lain',
    ];

    protected $table = 'catatan_kesehatan';

    public function anak(): BelongsTo
    {
        return $this->belongsTo(Anak::class);
    }

    /** True jika minimal satu kolom informasi kesehatan anak terisi. */
    public function memilikiKondisiKhusus(): bool
    {
        return filled($this->riwayat_medis)
            || filled($this->alergi)
            || filled($this->pantangan_makanan)
            || filled($this->catatan);
    }

    /** True jika orang tua mengonfirmasi anak tidak memiliki kondisi kesehatan khusus. */
    public function tanpaKondisiKhusus(): bool
    {
        return ! $this->memilikiKondisiKhusus();
    }
}
