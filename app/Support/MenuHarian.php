<?php

namespace App\Support;

use App\Models\JadwalKegiatan;
use App\Models\MenuMakan;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Menghubungkan menu makan (PBI-06) dengan jadwal harian: menu per tanggal dan
 * menu yang cocok untuk kegiatan makan di linimasa (mis. kegiatan "Makan siang").
 */
class MenuHarian
{
    /** Kata kunci nama kegiatan untuk tiap waktu makan, diperiksa berurutan. */
    private const KATA_KUNCI = [
        'sarapan' => ['sarapan', 'makan pagi'],
        'makan_siang' => ['makan siang'],
        'camilan' => ['camilan', 'snack', 'kudapan'],
    ];

    /** @return Collection<string, MenuMakan> menu pada tanggal itu, dikunci waktu makan */
    public static function pada(?CarbonInterface $tanggal = null): Collection
    {
        return MenuMakan::query()
            ->whereDate('tanggal', ($tanggal ?? today())->toDateString())
            ->get()
            ->keyBy('waktu_makan');
    }

    /**
     * Menu yang cocok dengan sebuah kegiatan di linimasa, atau null bila kegiatannya bukan waktu makan.
     * Dicocokkan lewat nama kegiatan dulu; bila namanya umum (mis. "Makan") tapi jenisnya makan,
     * waktu makan ditentukan dari jam mulainya.
     */
    public static function untukKegiatan(Collection $menu, JadwalKegiatan $kegiatan): ?MenuMakan
    {
        $nama = mb_strtolower($kegiatan->nama_kegiatan);

        foreach (self::KATA_KUNCI as $waktu => $kata) {
            foreach ($kata as $k) {
                if (str_contains($nama, $k)) {
                    return $menu->get($waktu);
                }
            }
        }

        if ($kegiatan->jenis_kegiatan !== 'makan') {
            return null;
        }

        $jam = substr((string) $kegiatan->jam_mulai, 0, 5);

        return $menu->get(match (true) {
            $jam < '10:00' => 'sarapan',
            $jam < '14:00' => 'makan_siang',
            default => 'camilan',
        });
    }
}
