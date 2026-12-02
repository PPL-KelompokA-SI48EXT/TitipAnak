<?php

namespace App\Livewire\Admin;

use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

/**
 * PBI-14c: Admin mengubah jadwal shift jika ada pergantian pengasuh.
 *
 * Aturan validasi dan pengecekan bentrok sama dengan pembuatan jadwal (JadwalShiftBuat).
 */
#[Title('Ubah Jadwal Shift')]
class JadwalShiftUbah extends JadwalShiftBuat
{
    #[Locked]
    public int $jadwalId;

    public function mount(JadwalShift $jadwal): void
    {
        $this->jadwalId = $jadwal->id;
        $this->pengasuh_id = (string) $jadwal->pengasuh_id;
        $this->kelompok_usia_id = (string) $jadwal->kelompok_usia_id;
        $this->hari = (string) $jadwal->hari;
        $this->jam_mulai = substr($jadwal->jam_mulai, 0, 5);
        $this->jam_selesai = substr($jadwal->jam_selesai, 0, 5);
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola jadwal'), 403);

        $data = $this->validate();

        $mulai = $data['jam_mulai'].':00';
        $selesai = $data['jam_selesai'].':00';

        $berhasil = DB::transaction(function () use ($data, $mulai, $selesai): bool {
            $jadwal = JadwalShift::query()->lockForUpdate()->find($this->jadwalId);
            if (! $jadwal) {
                $this->jadwalHilang();

                return false;
            }

            $penggantian = $jadwal->pengganti()->where('tanggal', '>=', today()->toDateString())->get();
            $petugas = User::query()->whereKey($penggantian->pluck('pengasuh_id')->push($data['pengasuh_id'])->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($penggantian->isNotEmpty() && (int) $data['hari'] !== (int) $jadwal->hari) {
                $this->addError('hari', 'Shift ini sudah punya pengganti untuk tanggal '.$penggantian->min('tanggal').'. Kembalikan jadwal tanggal tersebut ke pengasuh rutin sebelum mengubah hari.');

                return false;
            }

            if ($this->bentrok($data, $mulai, $selesai, $jadwal->id)) {
                $this->addError('jam_mulai', 'Pengasuh ini sudah punya shift yang bertabrakan pada hari dan jam tersebut.');

                return false;
            }

            foreach ($penggantian as $ganti) {
                $pengasuh = $petugas->get($ganti->pengasuh_id);
                if (JadwalShift::query()->untukPetugasPadaTanggal($pengasuh, Carbon::parse($ganti->tanggal))
                    ->padaJam($mulai, $selesai)->whereKeyNot($jadwal->id)->exists()) {
                    $this->addError('jam_mulai', $pengasuh->nama.' sudah punya shift yang bertabrakan pada '.$ganti->tanggal.'.');

                    return false;
                }
            }

            $jadwal->update([...$data, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai]);

            return true;
        }, attempts: 3);

        if ($berhasil) {
            session()->flash('sukses', 'Jadwal shift berhasil diubah.');
            $this->redirectRoute('admin.jadwal-shift.index');
        }
    }

    /** Jadwal dihapus admin lain saat form ini terbuka: kembali ke daftar dengan pesan, bukan halaman error. */
    private function jadwalHilang(): void
    {
        session()->flash('galat', 'Jadwal shift ini sudah dihapus, perubahan tidak disimpan.');
        $this->redirectRoute('admin.jadwal-shift.index');
    }

    public function render(): View
    {
        $jadwal = JadwalShift::with('pengasuh:id,nama,aktif')->find($this->jadwalId);
        if (! $jadwal) {
            $this->jadwalHilang();

            return view('livewire.kosong');
        }

        return view('livewire.admin.jadwal-shift-ubah', [
            'pengasuh' => User::role('pengasuh')->where('aktif', true)->orderBy('nama')->get(['id', 'nama']),
            // Pengasuh lama yang sudah nonaktif tetap ditampilkan agar jelas siapa yang diganti.
            'pengasuhLama' => $jadwal->pengasuh,
            'kelompok' => KelompokUsia::orderBy('usia_min_bulan')->get(['id', 'nama', 'usia_min_bulan', 'usia_maks_bulan']),
            'hariList' => JadwalShift::HARI,
        ]);
    }
}
