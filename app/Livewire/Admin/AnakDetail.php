<?php

namespace App\Livewire\Admin;

use App\Models\Anak;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-12c: Admin melihat rincian data satu anak beserta orang tua, pendaftaran,
 * catatan kesehatan, dan penjemput terdaftar yang aktif.
 */
#[Title('Detail Data Anak')]
class AnakDetail extends Component
{
    #[Locked]
    public int $anakId;

    public function mount(int $anak): void
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $this->anakId = $this->cariAnak($anak)->id;
    }

    protected function cariAnak(int $id): Anak
    {
        return Anak::query()
            ->with([
                'orangTua:id,nama,email',
                'kelompokUsia:id,nama,usia_min_bulan,usia_maks_bulan',
                'pendaftaran:id,paket_layanan_id,status,created_at,diajukan_pada,diverifikasi_pada',
                'pendaftaran.paketLayanan:id,nama,harga',
                'catatanKesehatan',
                'penjemputTerdaftar' => fn ($query) => $query->where('aktif', true)->orderBy('nama_lengkap'),
            ])
            ->findOrFail($id);
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('verifikasi pendaftaran'), 403);

        $anak = $this->cariAnak($this->anakId);

        return view('livewire.admin.anak-detail', [
            'anak' => $anak,
            'profilOrangTua' => DB::table('profil_orang_tua')
                ->where('pengguna_id', $anak->orang_tua_id)
                ->first(['no_hp', 'alamat', 'pekerjaan', 'kontak_darurat']),
            'bisaPeriksaPendaftaran' => $anak->pendaftaran !== null
                && in_array($anak->pendaftaran->status, PendaftaranIndex::STATUS_MASUK, true),
        ]);
    }
}
