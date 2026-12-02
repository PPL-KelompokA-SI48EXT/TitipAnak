<?php

namespace App\Livewire\OrangTua;

use App\Livewire\Dashboard;
use App\Models\Anak;
use App\Models\JadwalKegiatan;
use App\Models\JadwalShift;
use App\Models\KabarAnak;
use App\Models\Kehadiran;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-16f: Orang tua melihat kabar anaknya hari ini: sudah tiba atau belum, kondisi saat tiba,
 * kegiatan yang sedang berlangsung, dan siapa yang menjemput.
 *
 * Menampilkan presensi, jadwal kegiatan, dan kabar yang dikirim pengasuh kepada orang tua anak.
 */
#[Title('Kabar Hari Ini')]
class KabarHariIni extends Component
{
    #[Locked]
    public ?int $pembaruan = null;

    public const STATUS_BELUM = 'belum';

    public const STATUS_HADIR = 'hadir';

    public const STATUS_PULANG = 'pulang';

    /** Ikon kondisi saat tiba, selaras dengan form check-in pengasuh. */
    public const IKON_KONDISI = [
        'Sehat dan ceria' => '😊',
        'Batuk atau pilek' => '🤧',
        'Kurang tidur' => '😴',
        'Rewel' => '😢',
        'Demam ringan' => '🤒',
    ];

    public function mount(?int $pembaruan = null): void
    {
        $this->pembaruan = $pembaruan;
    }

    public function bukaKabar(int $id): void
    {
        $user = auth()->user();
        abort_unless($user?->can('lihat jadwal anak'), 403);

        KabarAnak::query()->untukOrangTua($user)->findOrFail($id)->tandaiDibaca();
        $this->redirectRoute('orang-tua.kabar-hari-ini', ['pembaruan' => $id]);
    }

    public function render(): View
    {
        $orangTua = auth()->user();
        abort_unless($orangTua?->can('lihat jadwal anak'), 403);

        $hariIni = today();
        $kabarOrangTua = KabarAnak::query()->untukOrangTua($orangTua);
        $detailKabar = $this->pembaruan === null
            ? null
            : (clone $kabarOrangTua)->with(['anak:id,nama_lengkap', 'pengasuh:id,nama'])->findOrFail($this->pembaruan);
        $riwayatInsiden = $detailKabar?->laporan_insiden_id
            ? (clone $kabarOrangTua)->where('laporan_insiden_id', $detailKabar->laporan_insiden_id)
                ->where('anak_id', $detailKabar->anak_id)->with('pengasuh:id,nama')->orderBy('waktu_kejadian')->orderBy('id')->get()
            : collect();

        $anak = Anak::query()
            ->where('orang_tua_id', $orangTua->id)
            ->where('status', 'aktif')
            ->with('kelompokUsia:id,nama')
            ->orderBy('nama_lengkap')
            ->get();

        $kehadiran = Kehadiran::query()
            ->whereIn('anak_id', $anak->modelKeys())
            ->padaTanggal($hariIni)
            ->get()
            ->keyBy('anak_id');

        $sekarang = now()->format('H:i:s');
        $kegiatan = JadwalKegiatan::harianUntukKelompok($anak->pluck('kelompok_usia_id')->filter(), $hariIni);
        $kabarPengasuh = $kabarOrangTua
            ->whereIn('anak_id', $anak->modelKeys())
            ->when($detailKabar, fn ($query) => $query->whereKeyNot($detailKabar->id))
            ->whereNotIn('id', $riwayatInsiden->pluck('id'))
            ->padaTanggal($hariIni)
            ->with('pengasuh:id,nama')
            ->orderByDesc('id')
            ->get()
            ->groupBy('anak_id');

        $kabar = $anak->map(function (Anak $a) use ($kehadiran, $kegiatan, $kabarPengasuh, $sekarang) {
            $hadir = $kehadiran->get($a->id);
            $daftar = $kegiatan->get($a->kelompok_usia_id, collect());
            $linimasa = $kabarPengasuh->get($a->id, collect())->map(fn (KabarAnak $item) => [
                'jenis' => 'kabar', 'waktu' => $item->waktu_kejadian, 'kabar' => $item,
            ]);
            if ($hadir) {
                $linimasa->push(['jenis' => 'datang', 'waktu' => $hadir->check_in_pada]);
            }
            if ($hadir?->check_out_pada) {
                $linimasa->push(['jenis' => 'pulang', 'waktu' => $hadir->check_out_pada]);
            }

            return [
                'anak' => $a,
                'kehadiran' => $hadir,
                'linimasa' => $linimasa->sortByDesc('waktu'),
                'status' => match (true) {
                    $hadir === null => self::STATUS_BELUM,
                    $hadir->check_out_pada !== null => self::STATUS_PULANG,
                    default => self::STATUS_HADIR,
                },
                'berlangsung' => $daftar->first(fn ($g) => $g->jam_mulai <= $sekarang && $sekarang < $g->jam_selesai),
                'berikutnya' => $daftar->first(fn ($g) => $g->jam_mulai > $sekarang),
                'adaJadwal' => $daftar->isNotEmpty(),
            ];
        });

        return view('livewire.orang-tua.kabar-hari-ini', [
            'kabar' => $kabar,
            'detailKabar' => $detailKabar,
            'riwayatInsiden' => $riwayatInsiden,
            'hariIni' => $hariIni,
            'hariList' => JadwalShift::HARI,
            'ikonKondisi' => self::IKON_KONDISI,
            'menuMakan' => $kabar->isNotEmpty() ? Dashboard::menuMakanHariIni() : collect(),
        ]);
    }
}
