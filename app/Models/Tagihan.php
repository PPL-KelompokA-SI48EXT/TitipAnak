<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'pendaftaran_id',
    'nomor_tagihan',
    'jumlah',
    'status',
    'jenis',
    'diterbitkan_pada',
    'jatuh_tempo',
    'lunas_pada',
    'berlaku_mulai',
    'berlaku_sampai',
])]
class Tagihan extends Model
{
    use SoftDeletes;

    protected $table = 'tagihan';

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'diterbitkan_pada' => 'datetime',
            'jatuh_tempo' => 'date',
            'lunas_pada' => 'datetime',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public static function buatNomorBaru(): string
    {
        do {
            $nomor = 'TGH-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('nomor_tagihan', $nomor)->exists());

        return $nomor;
    }

    /**
     * Hitung periode mulai & berakhir saat tagihan dilunasi berdasarkan durasi_hari paket.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function hitungPeriodeBerlaku(): array
    {
        $durasi = max(1, (int) ($this->pendaftaran?->paketLayanan?->durasi_hari ?? 30));

        $lunasSebelumnya = static::query()
            ->where('pendaftaran_id', $this->pendaftaran_id)
            ->where('id', '!=', $this->id)
            ->where('status', 'lunas')
            ->whereNotNull('berlaku_sampai')
            ->orderByDesc('berlaku_sampai')
            ->first();

        $mulai = ($lunasSebelumnya?->berlaku_sampai && $lunasSebelumnya->berlaku_sampai->gte(today()))
            ? $lunasSebelumnya->berlaku_sampai->copy()->addDay()
            : today();

        $sampai = $mulai->copy()->addDays($durasi - 1);

        return [$mulai, $sampai];
    }

    /**
     * Lunasi tagihan dari verifikasi pembayaran dan setujui pendaftaran terkait bila masih menunggu.
     */
    public function lunasiDariVerifikasi(int $adminId): void
    {
        $this->loadMissing(['pendaftaran.paketLayanan', 'pendaftaran.anak']);

        [$mulai, $sampai] = $this->hitungPeriodeBerlaku();

        $this->update([
            'status' => 'lunas',
            'lunas_pada' => now(),
            'berlaku_mulai' => $mulai->toDateString(),
            'berlaku_sampai' => $sampai->toDateString(),
        ]);

        $this->pendaftaran?->setujuiDariPembayaran($adminId);
    }
}
