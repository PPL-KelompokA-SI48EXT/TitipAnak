<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'tagihan_id',
    'diajukan_oleh_id',
    'path_bukti',
    'jumlah',
    'status',
    'diajukan_pada',
    'diverifikasi_oleh_id',
    'diverifikasi_pada',
    'catatan',
])]
class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'diajukan_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    /**
     * Catat pengajuan pembayaran baru berstatus menunggu untuk tagihan tertentu.
     */
    public static function ajukanUntukTagihan(Tagihan $tagihan, int $userId, string $pathBukti): self
    {
        return static::create([
            'tagihan_id' => $tagihan->id,
            'diajukan_oleh_id' => $userId,
            'path_bukti' => $pathBukti,
            'jumlah' => $tagihan->jumlah,
            'status' => 'menunggu',
            'diajukan_pada' => now(),
        ]);
    }

    /**
     * Temukan bukti pembayaran milik orang tua yang masih berstatus menunggu pada tagihan belum lunas.
     */
    public static function temukanDapatDihapusOleh(int $id, int $orangTuaId): self
    {
        return static::query()
            ->with('tagihan:id,nomor_tagihan')
            ->whereKey($id)
            ->where('diajukan_oleh_id', $orangTuaId)
            ->where('status', 'menunggu')
            ->whereHas('tagihan', fn ($q) => $q
                ->where('status', 'belum_lunas')
                ->whereHas('pendaftaran', fn ($p) => $p->where('orang_tua_id', $orangTuaId)))
            ->firstOrFail();
    }

    /**
     * Hapus file bukti pembayaran dari penyimpanan lokal beserta catatannya.
     */
    public function hapusBukti(): void
    {
        Storage::disk('local')->delete($this->path_bukti);
        $this->delete();
    }
}
