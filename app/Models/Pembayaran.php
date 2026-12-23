<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Fillable([
    'tagihan_id',
    'diajukan_oleh_id',
    'path_bukti',
    'jumlah',
    'status',
    'diajukan_pada',
    'diverifikasi_oleh_id',
    'diverifikasi_pada',
    'catatan',
])]
class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'diajukan_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    /**
     * Catat pengajuan pembayaran baru berstatus menunggu untuk tagihan tertentu.
     */
    public static function ajukanUntukTagihan(Tagihan $tagihan, int $userId, string $pathBukti): self
    {
        return static::create([
            'tagihan_id' => $tagihan->id,
            'diajukan_oleh_id' => $userId,
            'path_bukti' => $pathBukti,
            'jumlah' => $tagihan->jumlah,
            'status' => 'menunggu',
            'diajukan_pada' => now(),
        ]);
    }

    /**
     * Temukan bukti pembayaran milik orang tua yang masih berstatus menunggu pada tagihan belum lunas.
     */
    public static function temukanDapatDihapusOleh(int $id, int $orangTuaId): self
    {
        return static::query()
            ->with('tagihan:id,nomor_tagihan')
            ->whereKey($id)
            ->where('diajukan_oleh_id', $orangTuaId)
            ->where('status', 'menunggu')
            ->whereHas('tagihan', fn ($q) => $q
                ->where('status', 'belum_lunas')
                ->whereHas('pendaftaran', fn ($p) => $p->where('orang_tua_id', $orangTuaId)))
            ->firstOrFail();
    }

    /**
     * Hapus file bukti pembayaran dari penyimpanan lokal beserta catatannya.
     */
    public function hapusBukti(): void
    {
        Storage::disk('local')->delete($this->path_bukti);
        $this->delete();
    }

    private static function queryRincianAdmin(): QueryBuilder
    {
        return DB::table('pembayaran as pb')
            ->join('tagihan as t', 't.id', '=', 'pb.tagihan_id')
            ->join(Pendaftaran::TABLE_ALIAS, 'p.id', '=', 't.pendaftaran_id')
            ->join('pengguna as u', 'u.id', '=', 'p.orang_tua_id')
            ->join('paket_layanan as pl', 'pl.id', '=', 'p.paket_layanan_id')
            ->whereNull('t.deleted_at')
            ->whereNull('p.deleted_at')
            ->select([
                'pb.id', 'pb.tagihan_id', 'pb.path_bukti',
                'pb.jumlah as jumlah_bayar', 'pb.status as status_pembayaran',
                'pb.diajukan_pada', 'pb.catatan', 't.nomor_tagihan',
                't.jumlah as jumlah_tagihan', 't.status as status_tagihan',
                'u.nama as nama_orang_tua', 'u.email as email_orang_tua',
                'pl.nama as nama_paket',
            ]);
    }

    public static function daftarUntukAdmin(string $filterStatus = ''): Collection
    {
        $query = self::queryRincianAdmin()
            ->orderByDesc('pb.diajukan_pada')
            ->orderByDesc('pb.id');

        if ($filterStatus !== '') {
            $query->where('pb.status', $filterStatus);
        }

        return $query->get();
    }

    public static function detailUntukAdmin(int $id): ?object
    {
        $pembayaran = self::queryRincianAdmin()->where('pb.id', $id)->first();

        if ($pembayaran === null) {
            return null;
        }

        return (object) [
            ...((array) $pembayaran),
            ...self::metadataBerkas($pembayaran->path_bukti),
        ];
    }

    /**
     * @return array{file_exists: bool, is_image: bool, is_pdf: bool, preview_url: ?string, mime: ?string}
     */
    private static function metadataBerkas(string $pathBukti): array
    {
        $exists = Storage::disk('local')->exists($pathBukti);
        $mime = $exists ? Storage::disk('local')->mimeType($pathBukti) : null;
        $isImage = (bool) ($mime && str_starts_with($mime, 'image/'));
        $isPdf = $mime === 'application/pdf' || str_ends_with(strtolower($pathBukti), '.pdf');
        $previewUrl = ($exists && $isImage)
            ? 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($pathBukti))
            : null;

        return [
            'file_exists' => $exists,
            'is_image' => $isImage,
            'is_pdf' => $isPdf,
            'preview_url' => $previewUrl,
            'mime' => $mime,
        ];
    }

    public static function temukanMenungguUntukAdmin(int $id): self
    {
        return static::query()
            ->with('tagihan:id,nomor_tagihan,jumlah,pendaftaran_id')
            ->whereKey($id)
            ->where('status', 'menunggu')
            ->whereHas('tagihan', fn ($q) => $q->where('status', 'belum_lunas'))
            ->firstOrFail();
    }

    public static function temukanValidUntukAdmin(int $id): self
    {
        return static::query()
            ->with('tagihan:id,nomor_tagihan')
            ->whereKey($id)
            ->whereHas('tagihan', fn ($q) => $q->whereHas('pendaftaran'))
            ->firstOrFail();
    }

    public function verifikasiOleh(int $adminId, ?string $catatan = null): void
    {
        DB::transaction(function () use ($adminId, $catatan) {
            $this->update([
                'status' => 'terverifikasi',
                'diverifikasi_oleh_id' => $adminId,
                'diverifikasi_pada' => now(),
                'catatan' => $catatan ?: null,
            ]);

            $this->tagihan->lunasiDariVerifikasi($adminId);
        });
    }

    public function tolakOleh(int $adminId, string $alasan): void
    {
        $this->update([
            'status' => 'ditolak',
            'diverifikasi_oleh_id' => $adminId,
            'diverifikasi_pada' => now(),
            'catatan' => $alasan,
        ]);
    }

    public function unduhBukti(): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($this->path_bukti), 404);

        $ext = pathinfo($this->path_bukti, PATHINFO_EXTENSION) ?: 'jpg';
        $namaFile = 'bukti-pembayaran-'.$this->tagihan->nomor_tagihan.'.'.$ext;

        return Storage::disk('local')->download($this->path_bukti, $namaFile);
    }
}
