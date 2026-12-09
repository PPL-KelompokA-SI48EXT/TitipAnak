<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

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
}
