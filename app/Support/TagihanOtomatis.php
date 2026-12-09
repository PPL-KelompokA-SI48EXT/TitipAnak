<?php

namespace App\Support;

use App\Models\Anak;
use App\Models\KelompokUsia;
use App\Models\Pendaftaran;
use App\Models\Tagihan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TagihanOtomatis
{
    public static function nomorTagihan(): string
    {
        do {
            $nomor = 'TGH-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Tagihan::withTrashed()->where('nomor_tagihan', $nomor)->exists());

        return $nomor;
    }

    /**
     * Terbitkan tagihan otomatis untuk pendaftaran jika belum memiliki tagihan aktif/awal.
     */
    public static function terbitkanUntukPendaftaran(Pendaftaran $pendaftaran, string $jenis = 'awal'): ?Tagihan
    {
        $paket = $pendaftaran->paketLayanan()->first();

        if ($paket === null) {
            return null;
        }

        $sudahAdaBelumLunas = Tagihan::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->where('status', 'belum_lunas')
            ->exists();

        if ($sudahAdaBelumLunas) {
            return null;
        }

        if ($jenis === 'awal' && Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->where('jenis', 'awal')->exists()) {
            return null;
        }

        return Tagihan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'nomor_tagihan' => self::nomorTagihan(),
            'jumlah' => $paket->harga,
            'status' => 'belum_lunas',
            'jenis' => $jenis,
            'diterbitkan_pada' => now(),
            'jatuh_tempo' => today()->addDays($jenis === 'perpanjangan' ? 7 : 10),
        ]);
    }

    /**
     * Terbitkan tagihan perpanjangan otomatis bagi pendaftaran yang masa langganannya sudah habis.
     */
    public static function terbitkanPerpanjanganJikaHabis(?int $orangTuaId = null): int
    {
        $query = Pendaftaran::query()
            ->where('status', 'disetujui')
            ->with('paketLayanan:id,harga,durasi_hari');

        if ($orangTuaId !== null) {
            $query->where('orang_tua_id', $orangTuaId);
        }

        $dibuat = 0;

        foreach ($query->get() as $pendaftaran) {
            $adaBelumLunas = Tagihan::query()
                ->where('pendaftaran_id', $pendaftaran->id)
                ->where('status', 'belum_lunas')
                ->exists();

            if ($adaBelumLunas) {
                continue;
            }

            $lunasTerakhir = Tagihan::query()
                ->where('pendaftaran_id', $pendaftaran->id)
                ->where('status', 'lunas')
                ->whereNotNull('berlaku_sampai')
                ->orderByDesc('berlaku_sampai')
                ->orderByDesc('id')
                ->first();

            if ($lunasTerakhir === null || $lunasTerakhir->berlaku_sampai === null) {
                continue;
            }

            if ($lunasTerakhir->berlaku_sampai->lt(today())) {
                if (self::terbitkanUntukPendaftaran($pendaftaran, 'perpanjangan') !== null) {
                    $dibuat++;
                }
            }
        }

        return $dibuat;
    }

    /**
     * Hitung periode mulai & berakhir saat tagihan dilunasi berdasarkan durasi_hari paket.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function hitungPeriodeBerlaku(Tagihan $tagihan): array
    {
        $durasi = max(1, (int) ($tagihan->pendaftaran?->paketLayanan?->durasi_hari ?? 30));

        $lunasSebelumnya = Tagihan::query()
            ->where('pendaftaran_id', $tagihan->pendaftaran_id)
            ->where('id', '!=', $tagihan->id)
            ->where('status', 'lunas')
            ->whereNotNull('berlaku_sampai')
            ->orderByDesc('berlaku_sampai')
            ->first();

        $mulai = ($lunasSebelumnya?->berlaku_sampai && $lunasSebelumnya->berlaku_sampai->gte(today()))
            ? $lunasSebelumnya->berlaku_sampai->copy()->addDay()
            : today();

        $sampai = $mulai->copy()->addDays($durasi - 1);

        return [$mulai, $sampai];
    }

    /**
     * Selesaikan verifikasi tagihan: set masa berlaku, dan jika pendaftaran masih menunggu_verifikasi,
     * langsung setujui pendaftaran serta aktifkan anak (memangkas tahap verifikasi terpisah).
     */
    public static function selesaikanVerifikasiTagihan(int $tagihanId, int $adminId): void
    {
        $tagihan = Tagihan::query()
            ->with(['pendaftaran.paketLayanan', 'pendaftaran.anak'])
            ->find($tagihanId);

        if ($tagihan === null) {
            return;
        }

        [$mulai, $sampai] = self::hitungPeriodeBerlaku($tagihan);

        DB::table('tagihan')
            ->where('id', $tagihan->id)
            ->update([
                'status' => 'lunas',
                'lunas_pada' => now(),
                'berlaku_mulai' => $mulai->toDateString(),
                'berlaku_sampai' => $sampai->toDateString(),
                'updated_at' => now(),
            ]);

        $pendaftaran = $tagihan->pendaftaran;

        if ($pendaftaran === null || $pendaftaran->status !== 'menunggu_verifikasi') {
            return;
        }

        $pendaftaran->update([
            'status' => 'disetujui',
            'diverifikasi_oleh_id' => $adminId,
            'diverifikasi_pada' => now(),
        ]);

        $anak = $pendaftaran->anak;

        if ($anak === null) {
            return;
        }

        $kelompokUsiaId = $anak->kelompok_usia_id ?? self::tentukanKelompokUsia($pendaftaran, $anak);

        $updateAnak = ['status' => 'aktif'];
        if ($kelompokUsiaId !== null) {
            $updateAnak['kelompok_usia_id'] = $kelompokUsiaId;
        }

        $anak->update($updateAnak);
    }

    protected static function tentukanKelompokUsia(Pendaftaran $pendaftaran, Anak $anak): ?int
    {
        $kelompokPaketId = $pendaftaran->paketLayanan?->kelompok_usia_id;

        if ($kelompokPaketId !== null) {
            $kelompokPaket = KelompokUsia::query()->withCount('anak')->find($kelompokPaketId);
            if ($kelompokPaket !== null && $kelompokPaket->anak_count < $kelompokPaket->kapasitas) {
                return $kelompokPaket->id;
            }
        }

        if ($anak->tanggal_lahir === null) {
            return null;
        }

        $usiaBulan = (int) floor($anak->tanggal_lahir->diffInMonths(now()));

        return KelompokUsia::query()
            ->withCount('anak')
            ->orderBy('usia_min_bulan')
            ->get()
            ->first(fn (KelompokUsia $k) => $usiaBulan >= $k->usia_min_bulan
                && $usiaBulan <= $k->usia_maks_bulan
                && $k->anak_count < $k->kapasitas)
            ?->id;
    }
}
