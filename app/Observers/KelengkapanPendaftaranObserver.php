<?php

namespace App\Observers;

use App\Models\Anak;
use App\Models\CatatanKesehatan;
use App\Models\Pendaftaran;
use App\Models\PenjemputTerdaftar;

/**
 * PBI-11d: ketika data anak, catatan kesehatan, atau penjemput disimpan, pendaftaran
 * Draft yang lengkap otomatis diajukan. Penghapusan catatan kesehatan mengembalikan
 * pendaftaran yang belum diverifikasi ke Draft bila kelengkapannya hilang.
 *
 * Didaftarkan di AppServiceProvider supaya model milik PBI lain tidak perlu diubah.
 */
class KelengkapanPendaftaranObserver
{
    public function saved(Anak|CatatanKesehatan|PenjemputTerdaftar $model): void
    {
        $pendaftaranId = $model instanceof Anak
            ? $model->pendaftaran_id
            : Anak::whereKey($model->anak_id)->value('pendaftaran_id');

        if ($pendaftaranId === null) {
            return;
        }

        Pendaftaran::query()
            ->where('status', 'draft')
            ->find($pendaftaranId)
            ?->ajukanJikaLengkap();
    }

    public function deleted(Anak|CatatanKesehatan|PenjemputTerdaftar $catatan): void
    {
        if (! $catatan instanceof CatatanKesehatan) {
            return;
        }
        $pendaftaranId = Anak::whereKey($catatan->anak_id)->value('pendaftaran_id');

        if ($pendaftaranId === null) {
            return;
        }

        $pendaftaran = Pendaftaran::query()
            ->where('status', 'menunggu_verifikasi')
            ->find($pendaftaranId);

        if ($pendaftaran !== null && ! $pendaftaran->dataLengkap()) {
            $pendaftaran->update([
                'status' => 'draft',
                'diajukan_pada' => null,
            ]);
        }
    }
}
