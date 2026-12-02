<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tanggal', 'pengasuh_id'])]
class PenggantiJadwalShift extends Model
{
    protected $table = 'pengganti_jadwal_shift';

    public function pengasuh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengasuh_id');
    }

    public function jadwalShift(): BelongsTo
    {
        return $this->belongsTo(JadwalShift::class);
    }
}
