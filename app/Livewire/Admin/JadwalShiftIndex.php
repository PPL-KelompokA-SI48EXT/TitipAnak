<?php

namespace App\Livewire\Admin;

use App\Models\JadwalShift;
use App\Models\KelompokUsia;
use App\Models\PenggantiJadwalShift;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * PBI-14b: Admin melihat seluruh jadwal shift untuk memantau penugasan.
 *
 * Kalender memadukan pola mingguan dengan pengganti pada tanggal tertentu.
 * Tampilan: minggu (kolom per hari), bulan (grid bulanan), dan daftar (tabel).
 */
#[Title('Jadwal Shift')]
class JadwalShiftIndex extends Component
{
    public const MODE = ['minggu', 'bulan', 'daftar'];

    public const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    #[Url(except: 'minggu')]
    public string $mode = 'minggu';

    /** Tanggal acuan kalender (Y-m-d). Kosong = hari ini. */
    #[Url(except: '')]
    public string $tanggal = '';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $kelompok = '';

    /** Hanya dipakai pada tampilan daftar. */
    #[Url(except: '')]
    public string $hari = '';

    /** Jadwal yang sedang menunggu konfirmasi hapus (null = dialog tertutup). */
    public ?int $hapusId = null;

    public function setMode(string $mode): void
    {
        $this->mode = in_array($mode, self::MODE, true) ? $mode : 'minggu';
    }

    /** Geser kalender: $arah = -1 sebelumnya, 1 berikutnya (minggu atau bulan sesuai tampilan). */
    public function pindah(int $arah): void
    {
        $acuan = $this->acuan();

        $this->tanggal = ($this->mode === 'bulan'
            ? $acuan->copy()->startOfMonth()->addMonthsNoOverflow($arah)
            : $acuan->copy()->addWeeks($arah)
        )->toDateString();
    }

    public function hariIni(): void
    {
        $this->tanggal = '';
    }

    /** Klik tanggal di kalender bulan: buka minggu yang memuat tanggal itu. */
    public function pilihTanggal(string $tanggal): void
    {
        $this->tanggal = Carbon::parse($tanggal)->toDateString();
        $this->mode = 'minggu';
    }

    public function konfirmasiHapus(int $id): void
    {
        $this->hapusId = JadwalShift::whereKey($id)->value('id');
    }

    public function batalHapus(): void
    {
        $this->hapusId = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola jadwal'), 403);

        $jadwal = $this->hapusId ? JadwalShift::find($this->hapusId) : null;
        $this->batalHapus();

        if (! $jadwal) {
            session()->flash('sukses', 'Jadwal shift sudah tidak ada.');

            return;
        }

        $jadwal->delete();
        session()->flash('sukses', 'Jadwal shift berhasil dihapus.');
    }

    public function resetFilter(): void
    {
        $this->reset('q', 'kelompok', 'hari');
    }

    private function acuan(): Carbon
    {
        try {
            return $this->tanggal !== '' ? Carbon::parse($this->tanggal)->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }

    public function render(): View
    {
        $mode = in_array($this->mode, self::MODE, true) ? $this->mode : 'minggu';
        $acuan = $this->acuan();
        $awalPekan = $acuan->copy()->startOfWeek(Carbon::MONDAY);
        $awalBulan = $acuan->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $akhirBulan = $acuan->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $pengganti = $mode === 'daftar' ? collect() : PenggantiJadwalShift::query()
            ->whereBetween('tanggal', $mode === 'bulan'
                ? [$awalBulan->toDateString(), $akhirBulan->toDateString()]
                : [$awalPekan->toDateString(), $awalPekan->copy()->addDays(6)->toDateString()])
            ->with('pengasuh:id,nama')->get()->keyBy(fn ($ganti) => $ganti->jadwal_shift_id.'-'.$ganti->tanggal);
        $kata = mb_strtolower(trim($this->q));

        $jadwal = JadwalShift::query()
            ->with(['pengasuh:id,nama', 'kelompokUsia:id,nama'])
            ->when($kata !== '', function ($query) use ($kata, $pengganti) {
                $idPengganti = $pengganti->filter(fn ($ganti) => str_contains(mb_strtolower($ganti->pengasuh->nama), $kata))
                    ->pluck('jadwal_shift_id');
                $query->where(fn ($shift) => $shift
                    ->whereHas('pengasuh', fn ($p) => $p->where('nama', 'like', '%'.trim($this->q).'%'))
                    ->orWhereIn('id', $idPengganti));
            })
            ->when($this->kelompok !== '', fn ($query) => $query->where('kelompok_usia_id', $this->kelompok))
            ->when($mode === 'daftar' && $this->hari !== '', fn ($query) => $query->where('hari', $this->hari))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();

        // Pekan yang memuat tanggal acuan (Senin-Minggu).
        $pekan = collect(range(0, 6))->map(fn ($i) => $awalPekan->copy()->addDays($i));

        // Grid bulan: minggu-minggu penuh yang menutupi bulan acuan.
        $hari = $awalBulan->copy();
        $grid = [];
        while ($hari->lte($akhirBulan)) {
            $grid[] = collect(range(0, 6))->map(fn ($i) => $hari->copy()->addDays($i));
            $hari->addWeek();
        }

        return view('livewire.admin.jadwal-shift-index', [
            'mode' => $mode,
            'acuan' => $acuan,
            'jadwal' => $jadwal,
            'perHari' => $jadwal->groupBy('hari'),
            'pengganti' => $pengganti,
            'kata' => $kata,
            'semua' => JadwalShift::count(),
            'hapusJadwal' => $this->hapusId ? JadwalShift::with(['pengasuh:id,nama', 'kelompokUsia:id,nama'])->find($this->hapusId) : null,
            'pekan' => $pekan,
            'grid' => $grid,
            'bulanList' => self::BULAN,
            'kelompokList' => KelompokUsia::orderBy('usia_min_bulan')->get(['id', 'nama']),
            'hariList' => JadwalShift::HARI,
        ]);
    }
}
