<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['anak_id', 'pengasuh_id', 'laporan_insiden_id', 'token_kirim', 'judul', 'catatan', 'tindakan', 'kondisi', 'perkembangan', 'waktu_kejadian', 'path_foto'])]
class KabarAnak extends Model
{
    protected $table = 'kabar_anak';

    protected function casts(): array
    {
        return ['waktu_kejadian' => 'datetime', 'perkembangan' => 'boolean'];
    }

    public function anak(): BelongsTo
    {
        return $this->belongsTo(Anak::class);
    }

    public function pengasuh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengasuh_id');
    }

    public function scopeUntukOrangTua(Builder $query, User $orangTua): void
    {
        $query->whereHas('anak', fn (Builder $anak) => $anak->where('orang_tua_id', $orangTua->id));
    }

    public function scopePadaTanggal(Builder $query, CarbonInterface $tanggal): void
    {
        $query->where('waktu_kejadian', '>=', $tanggal)->where('waktu_kejadian', '<', $tanggal->copy()->addDay());
    }

    public function tandaiDibaca(): void
    {
        static::query()->whereKey($this->id)->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);
    }
}
