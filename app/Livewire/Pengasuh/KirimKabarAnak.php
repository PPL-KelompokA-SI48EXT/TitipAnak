<?php

namespace App\Livewire\Pengasuh;

use App\Models\Anak;
use App\Models\KabarAnak;
use App\Models\LaporanInsiden;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Title('Kirim Kabar Anak')]
class KirimKabarAnak extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $tokenKirim;

    public const AKTIVITAS_CEPAT = ['Sedang makan', 'Sedang bermain', 'Sedang tidur'];

    #[Locked]
    public ?int $anakTetap = null;

    #[Locked]
    public ?int $laporanId = null;

    #[Locked]
    public ?string $tanggalLaporan = null;

    #[Locked]
    public ?string $dari = null;

    public string $anakId = '';

    public string $jenis = 'aktivitas';

    public string $judul = '';

    public string $catatan = '';

    public string $tindakan = '';

    public string $kondisi = '';

    public string $jamKejadian = '';

    public $foto = null;

    public function mount(): void
    {
        $this->tokenKirim = (string) Str::uuid();
        $pengasuh = $this->pengasuh();
        $anakId = filter_var(request()->query('anak'), FILTER_VALIDATE_INT);
        $laporanId = filter_var(request()->query('insiden'), FILTER_VALIDATE_INT);
        $dari = request()->query('dari');
        $this->dari = in_array($dari, ['presensi', 'dashboard'], true) ? $dari : null;

        if ($laporanId !== false) {
            $laporan = $this->insidenDapatDiperbarui($pengasuh, $laporanId);
            $this->laporanId = $laporan->id;
            $this->tanggalLaporan = $laporan->waktu_kejadian->toDateString();
            $anakId = $laporan->anak_id;
            $this->jenis = 'insiden';
            $this->judul = 'Perkembangan kondisi';
        }

        if ($anakId !== false) {
            $this->anakTetap = $this->anakDiasuh($pengasuh)->findOrFail($anakId)->id;
            $this->anakId = (string) $this->anakTetap;
        }
    }

    public function kirim(): void
    {
        $pengasuh = $this->pengasuh();
        $sebelumnya = $this->laporanId === null ? null : $this->insidenDapatDiperbarui($pengasuh, $this->laporanId);
        $this->anakId = $this->anakTetap === null ? $this->anakId : (string) $this->anakTetap;
        if ($sebelumnya) {
            $this->jenis = 'insiden';
        }

        $data = $this->validasiKirim($this->jenis === 'insiden' && $sebelumnya === null);

        $waktu = now();
        $anak = Anak::query()->diasuhOleh($pengasuh, $waktu)->find($data['anakId']);
        abort_unless($anak, 403);

        $insiden = $data['jenis'] === 'insiden';
        abort_if($insiden && ! $pengasuh->can('buat laporan insiden'), 403);

        if (! $this->terapkanJamKejadian($data['jamKejadian'] ?? null, $waktu)) {
            return;
        }

        $isi = [
            'anak_id' => $anak->id,
            'pengasuh_id' => $pengasuh->id,
            'waktu_kejadian' => $waktu,
            'judul' => trim($data['judul']),
            'catatan' => filled($data['catatan']) ? trim($data['catatan']) : null,
            'tindakan' => $insiden && filled($data['tindakan']) ? trim($data['tindakan']) : null,
            'kondisi' => $insiden ? trim($data['kondisi']) : null,
        ];

        if (! $this->sudahDikirim($pengasuh->id) && ! $this->simpanKabar($isi, $sebelumnya, $insiden)) {
            return;
        }

        $this->selesaiKirim($anak);
    }

    /** @return array<string, mixed> */
    private function validasiKirim(bool $insidenBaru): array
    {
        return $this->validate([
            'anakId' => ['required', 'integer'],
            'jenis' => ['required', 'in:aktivitas,insiden'],
            'judul' => ['required', 'string', 'max:150', 'regex:/\S/u'],
            'catatan' => [Rule::requiredIf($insidenBaru), 'nullable', 'string', 'max:3000'],
            'tindakan' => [Rule::requiredIf($insidenBaru), 'nullable', 'string', 'max:2000'],
            'kondisi' => ['required_if:jenis,insiden', 'nullable', 'string', 'max:1000'],
            'jamKejadian' => ['exclude_unless:jenis,insiden', 'nullable', 'date_format:H:i'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], attributes: ['anakId' => 'anak']);
    }

    /** Pasang jam kejadian ke $waktu; false (dan pesan galat) bila jamnya melewati jam sekarang. */
    private function terapkanJamKejadian(?string $jam, Carbon $waktu): bool
    {
        if (! filled($jam)) {
            return true;
        }

        if ($jam > $waktu->format('H:i')) {
            $this->addError('jamKejadian', 'Jam kejadian tidak boleh melewati jam sekarang.');

            return false;
        }

        $waktu->setTimeFromTimeString($jam);

        return true;
    }

    /**
     * Simpan foto (bila ada) dan kabar beserta laporan insiden-nya dalam satu transaksi.
     * Mengembalikan false bila foto gagal disimpan.
     *
     * @param  array{anak_id: int, pengasuh_id: int, waktu_kejadian: Carbon, judul: string, catatan: ?string, tindakan: ?string, kondisi: ?string}  $isi
     */
    private function simpanKabar(array $isi, ?LaporanInsiden $sebelumnya, bool $insiden): bool
    {
        $pathFoto = $this->foto?->storeAs('kabar-anak', Str::uuid().'.'.$this->foto->extension(), 'local');
        if ($pathFoto === false) {
            $this->addError('foto', 'Foto gagal disimpan. Silakan coba lagi.');

            return false;
        }

        try {
            DB::transaction(function () use ($isi, $sebelumnya, $insiden, $pathFoto): void {
                $laporan = $sebelumnya ?? ($insiden ? LaporanInsiden::create([
                    'anak_id' => $isi['anak_id'],
                    'pengasuh_id' => $isi['pengasuh_id'],
                    'waktu_kejadian' => $isi['waktu_kejadian'],
                    'judul' => $isi['judul'],
                    'deskripsi' => $isi['catatan'],
                    'tindakan' => $isi['tindakan'],
                ]) : null);

                KabarAnak::create([
                    'laporan_insiden_id' => $laporan?->id,
                    'token_kirim' => $this->tokenKirim,
                    'perkembangan' => $sebelumnya !== null,
                    'path_foto' => $pathFoto,
                ] + $isi);
            });
        } catch (Throwable $exception) {
            if ($pathFoto !== null) {
                Storage::disk('local')->delete($pathFoto);
            }

            if (! ($exception instanceof UniqueConstraintViolationException && $this->sudahDikirim($isi['pengasuh_id']))) {
                throw $exception;
            }
        }

        return true;
    }

    private function selesaiKirim(Anak $anak): void
    {
        $this->reset('jenis', 'judul', 'catatan', 'tindakan', 'kondisi', 'jamKejadian', 'foto');
        $this->tokenKirim = (string) Str::uuid();
        session()->flash('sukses', 'Kabar sudah dikirim ke orang tua '.$anak->nama_lengkap.'.');

        if ($this->laporanId !== null || $this->dari !== null) {
            session()->flash('kabarAnakId', $anak->id);
            $this->redirect($this->tautanKembali());
        }
    }

    public function pilihAktivitas(string $aktivitas): void
    {
        if ($this->jenis === 'aktivitas' && in_array($aktivitas, self::AKTIVITAS_CEPAT, true)) {
            $this->judul = $aktivitas;
            $this->resetValidation('judul');
        }
    }

    public function render(): View
    {
        $pengasuh = $this->pengasuh();

        return view('livewire.pengasuh.kirim-kabar-anak', [
            'daftarAnak' => $this->anakDiasuh($pengasuh)->orderBy('nama_lengkap')->get(),
            'anakTerpilih' => $this->anakTetap === null ? null : $this->anakDiasuh($pengasuh)->findOrFail($this->anakTetap),
            'laporan' => $this->laporanId === null ? null : $this->insidenDapatDiperbarui($pengasuh, $this->laporanId),
            'tautanKembali' => $this->tautanKembali(),
            'aktivitasCepat' => self::AKTIVITAS_CEPAT,
            'bolehLaporInsiden' => $pengasuh->can('buat laporan insiden'),
        ]);
    }

    private function pengasuh(): User
    {
        $user = auth()->user();
        abort_unless($user?->can('lihat jadwal sendiri'), 403);

        return $user;
    }

    private function sudahDikirim(int $pengasuhId): bool
    {
        return KabarAnak::query()->where('token_kirim', $this->tokenKirim)->where('pengasuh_id', $pengasuhId)->exists();
    }

    private function anakDiasuh(User $pengasuh): Builder
    {
        return Anak::query()->diasuhOleh($pengasuh, today());
    }

    private function insidenDapatDiperbarui(User $pengasuh, int $laporanId): LaporanInsiden
    {
        abort_unless($pengasuh->can('buat laporan insiden'), 403);

        return LaporanInsiden::query()
            ->whereIn('anak_id', $this->anakDiasuh($pengasuh)->select('id'))
            ->whereHas('kabarAnak', fn (Builder $query) => $query->whereColumn('kabar_anak.anak_id', 'laporan_insiden.anak_id'))
            ->findOrFail($laporanId);
    }

    private function tautanKembali(): string
    {
        if ($this->laporanId !== null) {
            return route('pengasuh.laporan-insiden.index', ['tanggal' => $this->tanggalLaporan]).'#insiden-'.$this->laporanId;
        }

        return match ($this->dari) {
            'dashboard' => route('dashboard').'#anak-'.$this->anakTetap,
            'presensi' => route('pengasuh.presensi').'#anak-'.$this->anakTetap,
            default => route('pengasuh.kirim-kabar-anak'),
        };
    }
}
