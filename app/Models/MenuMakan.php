<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tanggal',
    'waktu_makan',
    'nama_menu',
    'deskripsi',
    'dibuat_oleh_id',
])]
class MenuMakan extends Model
{
    protected $table = 'menu_makan';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh_id');
    }
}
