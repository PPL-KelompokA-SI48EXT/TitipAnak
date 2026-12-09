<?php

namespace App\Livewire;

use App\Models\Anak;
use App\Models\JadwalKegiatan;
use App\Models\JadwalShift;
use App\Models\KabarAnak;
use App\Models\Kehadiran;
use App\Models\KelompokUsia;
use App\Models\LampiranLaporan;
use App\Models\LaporanHarian;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Tagihan;
use App\Support\MenuHarian;
use App\Support\TagihanOtomatis;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-20: dashboard per peran (gambaran umum dalam satu layar).
 *
 * Hanya membaca data yang sudah ada. Pengumuman diambil dari PBI-07 (hanya yang sudah terbit).
 */
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function bukaKabar(int $id): void
    {
        $user = auth()->user();
        abort_unless($user?->can('lihat jadwal anak'), 403);

        $kabar = KabarAnak::query()->untukOrangTua($user)->findOrFail($id);
        $kabar->tandaiDibaca();
        $this->redirectRoute('orang-tua.kabar-hari-ini', ['pembaruan' => $id]);
    }

    public function render(): View
    {
        $user = auth()->user();
        $peran = collect(['admin', 'pengasuh', 'orang_tua'])->first(fn (string $p) => $user->hasRole($p));

        return view('livewire.dashboard', [
            'peran' => $peran,
            'hariIni' => today(),
            'data' => match ($peran) {
                'admin' => $this->dataAdmin(),
                'pengasuh' => $this->dataPengasuh(),
                'orang_tua' => $this->dataOrangTua(),
                default => [],
            },
        ]);
    }

    /** Status kehadiran seorang anak hari ini: belum, hadir, atau pulang. */
    private function statusKehadiran(?Kehadiran $k): string
    {
        return match (true) {
            $k === null => 'belum',
            $k->check_out_pada !== null => 'pulang',
            default => 'hadir',
        };
    }

    /** @return array<string, mixed> */
    private function dataAdmin(): array
    {
        $hariIni = today();

        $anak = Anak::query()->where('status', 'aktif')->get(['id', 'kelompok_usia_id']);
        $kehadiran = Kehadiran::query()->padaTanggal($hariIni)->get(['id', 'anak_id', 'check_out_pada'])->keyBy('anak_id');

        $perKelompok = KelompokUsia::query()->orderBy('usia_min_bulan')->get(['id', 'nama'])
            ->map(function (KelompokUsia $k) use ($anak, $kehadiran) {
                $status = $anak->where('kelompok_usia_id', $k->id)->map(fn (Anak $a) => $this->statusKehadiran($kehadiran->get($a->id)));

                return [
                    'nama' => $k->nama,
                    'total' => $status->count(),
                    'hadir' => $status->filter(fn ($s) => $s === 'hadir')->count(),
                    'pulang' => $status->filter(fn ($s) => $s === 'pulang')->count(),
                    'belum' => $status->filter(fn ($s) => $s === 'belum')->count(),
                ];
            })
            ->filter(fn (array $k) => $k['total'] > 0)
            ->values();

        $statusAnak = $anak->map(fn (Anak $a) => $this->statusKehadiran($kehadiran->get($a->id)));

        $belumLunas = Tagihan::query()->where('status', 'belum_lunas');

        // Jumlah anak yang hadir per hari selama 7 hari terakhir (termasuk hari ini).
        $awal = $hariIni->copy()->subDays(6);
        $perHari = Kehadiran::query()->antara($awal, $hariIni)->get(['tanggal'])->countBy(fn (Kehadiran $k) => $k->tanggal->toDateString());
        $tujuhHari = collect(range(0, 6))->map(function (int $i) use ($awal, $perHari) {
            $tanggal = $awal->copy()->addDays($i);

            return ['tanggal' => $tanggal, 'jumlah' => (int) $perHari->get($tanggal->toDateString(), 0)];
        });

        $notifikasiPembayaran = DB::table('pembayaran as pb')
            ->join('tagihan as t', 't.id', '=', 'pb.tagihan_id')
            ->join('pendaftaran as p', 'p.id', '=', 't.pendaftaran_id')
            ->join('pengguna as u', 'u.id', '=', 'p.orang_tua_id')
            ->join('paket_layanan as pl', 'pl.id', '=', 'p.paket_layanan_id')
            ->where('pb.status', 'menunggu')
            ->whereNull('t.deleted_at')
            ->whereNull('p.deleted_at')
            ->orderByDesc('pb.diajukan_pada')
            ->orderByDesc('pb.id')
            ->limit(5)
            ->get([
                'pb.id',
                'pb.jumlah',
                'pb.diajukan_pada',
                't.nomor_tagihan',
                'u.nama as nama_orang_tua',
                'pl.nama as nama_paket',
            ]);

        $notifikasiPendaftaran = Pendaftaran::query()
            ->where('status', 'menunggu_verifikasi')
            ->with(['orangTua:id,nama', 'paketLayanan:id,nama'])
            ->orderByDesc('diajukan_pada')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'orang_tua_id', 'paket_layanan_id', 'diajukan_pada']);

        return [
            'anakAktif' => $anak->count(),
            'hadir' => $statusAnak->filter(fn ($s) => $s === 'hadir')->count(),
            'pulang' => $statusAnak->filter(fn ($s) => $s === 'pulang')->count(),
            'pendaftaranMenunggu' => Pendaftaran::query()->where('status', 'menunggu_verifikasi')->count(),
            'tagihanBelumLunas' => (clone $belumLunas)->count(),
            'nominalBelumLunas' => (float) (clone $belumLunas)->sum('jumlah'),
            'pembayaranMenunggu' => DB::table('pembayaran')->where('status', 'menunggu')->count(),
            'notifikasiPembayaran' => $notifikasiPembayaran,
            'notifikasiPendaftaran' => $notifikasiPendaftaran,
            'perKelompok' => $perKelompok,
            'tujuhHari' => $tujuhHari,
            'maksHari' => max(1, (int) $tujuhHari->max('jumlah')),
        ];
    }

    /** @return array<string, mixed> */
    private function dataPengasuh(): array
    {
        $user = auth()->user();
        $hariIni = today();

        $shift = JadwalShift::tanggungJawab($user, $hariIni);
        $anak = Anak::query()->diasuhOleh($user, $hariIni)->with('kelompokUsia:id,nama')->orderBy('nama_lengkap')->get();
        $kehadiran = Kehadiran::query()->whereIn('anak_id', $anak->modelKeys())->padaTanggal($hariIni)->get()->keyBy('anak_id');

        $daftarAnak = $anak->map(fn (Anak $a) => [
            'anak' => $a,
            'kehadiran' => $kehadiran->get($a->id),
            'status' => $this->statusKehadiran($kehadiran->get($a->id)),
        ]);

        $sekarang = now()->format('H:i:s');
        $kegiatan = JadwalKegiatan::harianUntukKelompok($shift->pluck('kelompok_usia_id')->filter(), $hariIni);
        $perKelompok = $shift->unique('kelompok_usia_id')->map(function (JadwalShift $s) use ($kegiatan, $sekarang) {
            $daftar = $kegiatan->get($s->kelompok_usia_id, collect());

            return [
                'nama' => $s->kelompokUsia?->nama ?? '—',
                'berlangsung' => $daftar->first(fn ($g) => $g->jam_mulai <= $sekarang && $sekarang < $g->jam_selesai),
                'berikutnya' => $daftar->first(fn ($g) => $g->jam_mulai > $sekarang),
                'adaJadwal' => $daftar->isNotEmpty(),
            ];
        })->values();

        return [
            'shift' => $shift,
            'daftarAnak' => $daftarAnak,
            'jumlahAnak' => $daftarAnak->count(),
            'hadir' => $daftarAnak->where('status', 'hadir')->count(),
            'belum' => $daftarAnak->where('status', 'belum')->count(),
            'pulang' => $daftarAnak->where('status', 'pulang')->count(),
            'perKelompok' => $perKelompok,
            'pengumuman' => $this->pengumumanTerbaru('lihat pengumuman pengasuh'),
            'menuMakan' => MenuHarian::pada(),
        ];
    }

    /** @return array<string, mixed> */
    private function dataOrangTua(): array
    {
        $user = auth()->user();
        $hariIni = today();

        TagihanOtomatis::terbitkanPerpanjanganJikaHabis((int) $user->id);

        $anak = Anak::query()->where('orang_tua_id', $user->id)->where('status', 'aktif')->with('kelompokUsia:id,nama')->orderBy('nama_lengkap')->get();
        $kehadiran = Kehadiran::query()->whereIn('anak_id', $anak->modelKeys())->padaTanggal($hariIni)->get()->keyBy('anak_id');

        $pendaftaran = Pendaftaran::query()->where('orang_tua_id', $user->id)->latest('id')->get(['id', 'status']);
        $tagihan = Tagihan::query()
            ->whereIn('pendaftaran_id', $pendaftaran->modelKeys())
            ->where('status', 'belum_lunas')
            ->orderBy('jatuh_tempo')
            ->get(['id', 'pendaftaran_id', 'jumlah', 'jatuh_tempo']);

        $notifikasiPembayaran = DB::table('pembayaran as pb')
            ->join('tagihan as t', 't.id', '=', 'pb.tagihan_id')
            ->join('pendaftaran as p', 'p.id', '=', 't.pendaftaran_id')
            ->join('paket_layanan as pl', 'pl.id', '=', 'p.paket_layanan_id')
            ->where('p.orang_tua_id', $user->id)
            ->whereIn('pb.status', ['terverifikasi', 'ditolak'])
            ->whereNull('t.deleted_at')
            ->whereNull('p.deleted_at')
            ->where('pb.diverifikasi_pada', '>=', now()->subDays(14))
            ->orderByDesc('pb.diverifikasi_pada')
            ->orderByDesc('pb.id')
            ->limit(3)
            ->get([
                'pb.id',
                'pb.status',
                'pb.catatan',
                'pb.diverifikasi_pada',
                't.nomor_tagihan',
                't.berlaku_sampai',
                'pl.nama as nama_paket',
            ]);

        $bolehLaporan = $user->can('lihat laporan anak');
        $kabarHariIni = collect();
        $insidenBaru = null;
        if ($user->can('lihat jadwal anak')) {
            $kabar = KabarAnak::query()->untukOrangTua($user);
            $insidenBaru = (clone $kabar)->whereNotNull('laporan_insiden_id')->whereNull('dibaca_pada')
                ->with('anak:id,nama_lengkap')->latest('id')->first();
            $kabarHariIni = $kabar->whereIn('anak_id', $anak->modelKeys())->padaTanggal($hariIni)
                ->with('pengasuh:id,nama')->orderByDesc('waktu_kejadian')->orderByDesc('id')
                ->get()->unique('anak_id')->keyBy('anak_id');
        }

        return [
            'langkahBerikut' => $this->langkahBerikut($anak, $pendaftaran, $tagihan),
            'notifikasiPembayaran' => $notifikasiPembayaran,
            'insidenBaru' => $insidenBaru,
            'anak' => $anak->map(fn (Anak $a) => [
                'anak' => $a,
                'kabar' => $kabarHariIni->get($a->id),
                'kehadiran' => $kehadiran->get($a->id),
                'status' => $this->statusKehadiran($kehadiran->get($a->id)),
            ]),
            'pendaftaranPerStatus' => $pendaftaran->countBy('status'),
            'jumlahPendaftaran' => $pendaftaran->count(),
            'tagihanBelumLunas' => $tagihan->count(),
            'nominalBelumLunas' => (float) $tagihan->sum('jumlah'),
            'tagihanTerlambat' => $tagihan->filter(fn (Tagihan $t) => $t->jatuh_tempo !== null && $t->jatuh_tempo->lt($hariIni))->count(),
            'jatuhTempoTerdekat' => $tagihan->first(fn (Tagihan $t) => $t->jatuh_tempo !== null)?->jatuh_tempo,
            'bolehLihatLaporan' => $bolehLaporan,
            'laporanTerbaru' => $bolehLaporan ? $this->laporanTerbaru($anak, $hariIni) : collect(),
            'fotoTerbaru' => $bolehLaporan ? $this->fotoTerbaru($anak, $hariIni) : collect(),
            'pengumuman' => $this->pengumumanTerbaru('lihat pengumuman orang tua'),
            'menuMakan' => MenuHarian::pada(),
        ];
    }

    /**
     * Panduan untuk orang tua yang anaknya belum aktif: apa langkah berikutnya di alur pendaftaran.
     * Null bila sudah ada anak aktif (dashboard biasa sudah cukup).
     *
     * @return array{ikon: string, judul: string, teks: string, tombol: string, tautan: string, warna: string}|null
     */
    private function langkahBerikut(Collection $anak, Collection $pendaftaran, Collection $tagihan): ?array
    {
        if ($anak->isNotEmpty()) {
            return null;
        }

        $draft = $pendaftaran->firstWhere('status', 'draft');
        $menunggu = $pendaftaran->firstWhere('status', 'menunggu_verifikasi');
        $disetujui = $pendaftaran->firstWhere('status', 'disetujui');
        $tagihanMenungguBelumBayar = $menunggu !== null
            ? $tagihan->first(function (Tagihan $t) use ($menunggu) {
                if ((int) $t->pendaftaran_id !== (int) $menunggu->id) {
                    return false;
                }

                return ! DB::table('pembayaran')
                    ->where('tagihan_id', $t->id)
                    ->whereIn('status', ['menunggu', 'terverifikasi'])
                    ->exists();
            })
            : null;
        $paketPilihan = session('paket_pilihan_id');
        $tautanMulai = is_numeric($paketPilihan)
            ? route('orang-tua.pendaftaran.buat', ['paket' => (int) $paketPilihan])
            : route('orang-tua.pendaftaran.buat');

        return match (true) {
            $draft !== null => [
                'ikon' => '📝', 'judul' => 'Lanjutkan pendaftaran Anda', 'warna' => 'bg-yellow',
                'teks' => 'Pendaftaran masih Draft. Lengkapi data anak, catatan kesehatan, dan penjemput, lalu ajukan agar bisa diverifikasi Admin.',
                'tombol' => 'Lanjutkan pendaftaran', 'tautan' => route('orang-tua.pendaftaran.detail', $draft->id),
            ],
            $disetujui !== null && $tagihan->isNotEmpty() => [
                'ikon' => '💳', 'judul' => 'Pendaftaran disetujui, selesaikan pembayaran', 'warna' => 'bg-mint',
                'teks' => 'Unggah bukti pembayaran tagihan Anda. Setelah diverifikasi, anak bisa mulai dititipkan.',
                'tombol' => 'Bayar tagihan', 'tautan' => route('orang-tua.tagihan.index'),
            ],
            $menunggu !== null && $tagihanMenungguBelumBayar !== null => [
                'ikon' => '💳', 'judul' => 'Selesaikan pembayaran pendaftaran Anda', 'warna' => 'bg-mint',
                'teks' => 'Tagihan sudah terbit otomatis. Unggah bukti transfer agar Admin dapat memverifikasi pendaftaran dan pembayaran Anda sekaligus.',
                'tombol' => 'Bayar tagihan', 'tautan' => route('orang-tua.tagihan.index'),
            ],
            $menunggu !== null => [
                'ikon' => '⏳', 'judul' => 'Pendaftaran sedang diperiksa Admin', 'warna' => 'bg-blue',
                'teks' => 'Kami akan memverifikasi data Anda. Pantau statusnya di halaman pendaftaran.',
                'tombol' => 'Lihat status', 'tautan' => route('orang-tua.pendaftaran.detail', $menunggu->id),
            ],
            $pendaftaran->isEmpty() => [
                'ikon' => '👪', 'judul' => 'Selamat datang! Yuk daftarkan anak Anda', 'warna' => 'bg-yellow',
                'teks' => 'Pilih paket layanan, isi data anak, lalu ajukan pendaftaran. Hanya beberapa menit.',
                'tombol' => 'Mulai pendaftaran', 'tautan' => $tautanMulai,
            ],
            default => null,
        };
    }

    /**
     * PK4-141 dan PK4-142: tiga pengumuman terbit terbaru dari Admin (PBI-07).
     * Null bila pengguna tidak punya izin membaca pengumuman, supaya kartunya tidak ditampilkan.
     *
     * @return Collection<int, Pengumuman>|null
     */
    private function pengumumanTerbaru(string $izin): ?Collection
    {
        if (! auth()->user()->can($izin)) {
            return null;
        }

        return Pengumuman::query()
            ->where('status', 'terbit')
            ->where('terbit_pada', '<=', now())
            ->orderByDesc('terbit_pada')
            ->orderByDesc('id')
            ->limit(3)
            ->get(['id', 'judul', 'isi', 'terbit_pada']);
    }

    /**
     * PK4-142: laporan harian terakhir (sampai hari ini) untuk tiap anak aktif.
     *
     * @param  Collection<int, Anak>  $anak
     * @return Collection<int, array{anak: Anak, laporan: ?LaporanHarian}>
     */
    private function laporanTerbaru(Collection $anak, Carbon $hariIni): Collection
    {
        return $anak->map(fn (Anak $a) => [
            'anak' => $a,
            'laporan' => LaporanHarian::query()
                ->where('anak_id', $a->id)
                ->whereDate('tanggal', '<=', $hariIni->toDateString())
                ->with('pengasuh:id,nama')
                ->withCount('lampiran')
                ->orderByDesc('tanggal')
                ->first(),
        ]);
    }

    /**
     * PK4-142: foto kegiatan terbaru dari laporan harian anak-anak milik orang tua ini.
     *
     * @param  Collection<int, Anak>  $anak
     * @return Collection<int, LampiranLaporan>
     */
    private function fotoTerbaru(Collection $anak, Carbon $hariIni): Collection
    {
        $namaAnak = $anak->pluck('nama_lengkap', 'id');

        return LampiranLaporan::query()
            ->join('laporan_harian', 'laporan_harian.id', '=', 'lampiran_laporan.laporan_harian_id')
            ->whereIn('laporan_harian.anak_id', $anak->modelKeys())
            ->whereDate('laporan_harian.tanggal', '<=', $hariIni->toDateString())
            ->orderByDesc('laporan_harian.tanggal')
            ->orderByDesc('lampiran_laporan.id')
            ->limit(6)
            ->get(['lampiran_laporan.*', 'laporan_harian.anak_id', 'laporan_harian.tanggal as tanggal_laporan'])
            ->each(function (LampiranLaporan $f) use ($namaAnak) {
                $f->setAttribute('tanggal_laporan', Carbon::parse($f->getAttribute('tanggal_laporan')));
                $f->setAttribute('nama_anak', $namaAnak->get($f->getAttribute('anak_id')));
            });
    }
}
