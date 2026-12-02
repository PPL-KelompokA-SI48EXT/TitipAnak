<?php

namespace App\Livewire\Admin;

use App\Models\JadwalShift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ganti Pengasuh untuk Tanggal Ini')]
class JadwalShiftGanti extends Component
{
    #[Locked]
    public int $jadwalId;

    #[Locked]
    public string $tanggal;

    public string $pengasuhId = '';

    public function mount(JadwalShift $jadwal, string $tanggal): void
    {
        $this->jadwalId = $jadwal->id;
        $this->tanggal = $tanggal;
        $this->tanggalUntuk($jadwal);
        $this->pengasuhId = (string) $jadwal->pengganti()->where('tanggal', $tanggal)->value('pengasuh_id');
    }

    public function simpan(): void
    {
        $data = $this->validate(['pengasuhId' => ['required', 'integer']], attributes: ['pengasuhId' => 'pengasuh pengganti']);
        $this->terapkan((int) $data['pengasuhId']);
    }

    public function pakaiPengasuhRutin(): void
    {
        $this->terapkan(null);
    }

    private function terapkan(?int $pengasuhId): void
    {
        abort_unless(auth()->user()?->can('kelola jadwal'), 403);

        $berhasil = DB::transaction(function () use ($pengasuhId): bool {
            $jadwal = JadwalShift::query()->lockForUpdate()->findOrFail($this->jadwalId);
            $tanggal = $this->tanggalUntuk($jadwal);
            $pengasuh = User::role('pengasuh')->where('aktif', true)->lockForUpdate()
                ->find($pengasuhId ?? $jadwal->pengasuh_id);

            if (! $pengasuh || $this->shiftBentrok($jadwal)->untukPetugasPadaTanggal($pengasuh, $tanggal)->exists()) {
                $this->addError('pengasuhId', 'Pengasuh ini tidak tersedia pada jam tersebut. Pilih pengasuh lain.');

                return false;
            }

            if ($pengasuh->id === $jadwal->pengasuh_id) {
                $jadwal->pengganti()->where('tanggal', $this->tanggal)->delete();
            } else {
                $jadwal->pengganti()->updateOrCreate(['tanggal' => $this->tanggal], ['pengasuh_id' => $pengasuh->id]);
            }

            return true;
        }, attempts: 3);

        if ($berhasil) {
            session()->flash('sukses', 'Pengasuh untuk tanggal '.$this->tanggal.' sudah diperbarui.');
            $this->redirectRoute('admin.jadwal-shift.index', ['tanggal' => $this->tanggal]);
        }
    }

    private function tanggalUntuk(JadwalShift $jadwal): Carbon
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/D', $this->tanggal), 404);
        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $this->tanggal));
        abort_unless(checkdate($bulan, $hari, $tahun), 404);
        $tanggal = Carbon::parse($this->tanggal)->startOfDay();
        abort_unless($tanggal->dayOfWeekIso === (int) $jadwal->hari && $tanggal->gte(today()), 404);

        return $tanggal;
    }

    private function shiftBentrok(JadwalShift $jadwal): Builder
    {
        return JadwalShift::query()->padaJam($jadwal->jam_mulai, $jadwal->jam_selesai)->whereKeyNot($jadwal->id);
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('kelola jadwal'), 403);
        $jadwal = JadwalShift::with(['pengasuh:id,nama', 'kelompokUsia:id,nama'])->findOrFail($this->jadwalId);
        $tanggal = $this->tanggalUntuk($jadwal);
        $bentrok = $this->shiftBentrok($jadwal)->padaTanggal($tanggal)
            ->with(['pengganti' => fn ($query) => $query->where('tanggal', $this->tanggal)])
            ->get()->map(fn (JadwalShift $shift) => $shift->pengganti->first()?->pengasuh_id ?? $shift->pengasuh_id);
        $pengganti = $jadwal->pengganti()->with('pengasuh:id,nama')->where('tanggal', $this->tanggal)->first();

        return view('livewire.admin.jadwal-shift-ganti', [
            'jadwal' => $jadwal,
            'tgl' => $tanggal,
            'pengganti' => $pengganti?->pengasuh,
            'pengasuhTersedia' => User::role('pengasuh')->where('aktif', true)
                ->whereKeyNot($jadwal->pengasuh_id)->whereNotIn('id', $bentrok)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }
}
