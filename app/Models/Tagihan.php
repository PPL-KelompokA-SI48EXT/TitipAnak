<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'pendaftaran_id',
    'nomor_tagihan',
    'jumlah',
    'status',
    'jenis',
    'diterbitkan_pada',
    'jatuh_tempo',
    'lunas_pada',
    'berlaku_mulai',
    'berlaku_sampai',
])]
class Tagihan extends Model
{
    use SoftDeletes;

    protected $table = 'tagihan';

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'diterbitkan_pada' => 'datetime',
            'jatuh_tempo' => 'date',
            'lunas_pada' => 'datetime',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /**
     * Temukan tagihan milik orang tua yang siap menerima unggahan bukti pembayaran.
     */
    public static function temukanDapatDiunggahOleh(int $id, int $orangTuaId): self
    {
        return static::query()
            ->whereKey($id)
            ->where('status', 'belum_lunas')
            ->whereHas('pendaftaran', fn ($q) => $q->where('orang_tua_id', $orangTuaId))
            ->whereDoesntHave('pembayaran', fn ($q) => $q->whereIn('status', ['menunggu', 'terverifikasi']))
            ->firstOrFail();
    }

    /**
     * Ambil daftar tagihan milik orang tua beserta ringkasan status pembayarannya.
     */
    public static function daftarUntukOrangTua(int $orangTuaId): Collection
    {
        $query = self::queryDasarOrangTua($orangTuaId);

        foreach (self::subqueryPembayaranOrangTua() as $alias => $subquery) {
            $query->selectSub($subquery, $alias);
        }

        return $query
            ->orderByDesc('t.diterbitkan_pada')
            ->orderByDesc('t.id')
            ->get();
    }

    private static function queryDasarOrangTua(int $orangTuaId): QueryBuilder
    {
        return DB::table('tagihan as t')
            ->join(Pendaftaran::TABLE_ALIAS, 'p.id', '=', 't.pendaftaran_id')
            ->join('paket_layanan as pl', 'pl.id', '=', 'p.paket_layanan_id')
            ->where('p.orang_tua_id', $orangTuaId)
            ->whereNull('p.deleted_at')
            ->whereNull('t.deleted_at')
            ->select([
                't.id', 't.nomor_tagihan', 't.jumlah', 't.status', 't.jenis',
                't.diterbitkan_pada', 't.jatuh_tempo', 't.berlaku_mulai',
                't.berlaku_sampai', 'pl.nama as nama_paket',
            ]);
    }

    /**
     * @return array<string, QueryBuilder>
     */
    private static function subqueryPembayaranOrangTua(): array
    {
        return [
            'jumlah_pembayaran_aktif' => DB::table('pembayaran')
                ->selectRaw('count(*)')
                ->whereColumn('pembayaran.tagihan_id', 't.id')
                ->whereIn('status', ['menunggu', 'terverifikasi']),
            'pembayaran_menunggu_id' => self::subqueryPembayaranTerbaru('id', 'menunggu'),
            'status_pembayaran_terakhir' => self::subqueryPembayaranTerbaru('status'),
            'catatan_penolakan_terakhir' => self::subqueryPembayaranTerbaru('catatan', 'ditolak'),
        ];
    }

    private static function subqueryPembayaranTerbaru(string $kolom, ?string $status = null): QueryBuilder
    {
        $query = DB::table('pembayaran')
            ->select($kolom)
            ->whereColumn('pembayaran.tagihan_id', 't.id')
            ->orderByDesc('id')
            ->limit(1);

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query;
    }

    public static function buatNomorBaru(): string
    {
        do {
            $nomor = 'TGH-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('nomor_tagihan', $nomor)->exists());

        return $nomor;
    }

    /**
     * Hitung periode mulai & berakhir saat tagihan dilunasi berdasarkan durasi_hari paket.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function hitungPeriodeBerlaku(): array
    {
        $durasi = max(1, (int) ($this->pendaftaran?->paketLayanan?->durasi_hari ?? 30));

        $lunasSebelumnya = static::query()
            ->where('pendaftaran_id', $this->pendaftaran_id)
            ->where('id', '!=', $this->id)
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
     * Lunasi tagihan dari verifikasi pembayaran dan setujui pendaftaran terkait bila masih menunggu.
     */
    public function lunasiDariVerifikasi(int $adminId): void
    {
        $this->loadMissing(['pendaftaran.paketLayanan', 'pendaftaran.anak']);

        [$mulai, $sampai] = $this->hitungPeriodeBerlaku();

        $this->update([
            'status' => 'lunas',
            'lunas_pada' => now(),
            'berlaku_mulai' => $mulai->toDateString(),
            'berlaku_sampai' => $sampai->toDateString(),
        ]);

        $this->pendaftaran?->setujuiDariPembayaran($adminId);
    }

    public static function temukanBelumLunas(int $id): self
    {
        return static::query()
            ->whereKey($id)
            ->where('status', 'belum_lunas')
            ->firstOrFail();
    }

    public static function temukanDapatDihapus(int $id): self
    {
        return static::query()
            ->whereKey($id)
            ->where('status', 'belum_lunas')
            ->whereDoesntHave('pembayaran')
            ->firstOrFail();
    }

    /**
     * Ambil daftar tagihan untuk panel Admin beserta jumlah pembayaran dan pencarian opsional.
     */
    public static function daftarUntukAdmin(string $cari = ''): Collection
    {
        $query = DB::table('tagihan as t')
            ->join(Pendaftaran::TABLE_ALIAS, 'p.id', '=', 't.pendaftaran_id')
            ->join('pengguna as u', 'u.id', '=', 'p.orang_tua_id')
            ->join('paket_layanan as pl', 'pl.id', '=', 'p.paket_layanan_id')
            ->whereNull('t.deleted_at')
            ->select([
                't.id', 't.nomor_tagihan', 't.jumlah', 't.status',
                't.diterbitkan_pada', 't.jatuh_tempo', 'p.id as pendaftaran_id',
                'u.nama as nama_orang_tua', 'pl.nama as nama_paket',
            ])
            ->selectSub(
                DB::table('pembayaran')
                    ->selectRaw('count(*)')
                    ->whereColumn('pembayaran.tagihan_id', 't.id'),
                'jumlah_pembayaran'
            )
            ->orderByDesc('t.diterbitkan_pada')
            ->orderByDesc('t.id');

        if (trim($cari) !== '') {
            $pola = '%'.trim($cari).'%';
            $query->where(fn (QueryBuilder $q) => $q
                ->where('t.nomor_tagihan', 'like', $pola)
                ->orWhere('u.nama', 'like', $pola));
        }

        return $query->get();
    }
}
