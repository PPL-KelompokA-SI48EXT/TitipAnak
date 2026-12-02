<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['judul', 'isi', 'status', 'terbit_pada', 'dibuat_oleh_id'])]
class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected function casts(): array
    {
        return [
            'terbit_pada' => 'datetime',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh_id');
    }
}
