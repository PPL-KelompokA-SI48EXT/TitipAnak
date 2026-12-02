<?php

namespace App\Livewire\OrangTua;

use App\Models\Anak;
use App\Models\Pendaftaran;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-12a: Orang tua menambahkan data anak (nama lengkap, tanggal lahir, jenis kelamin)
 * pada pendaftaran Draft miliknya sendiri. Kelompok usia dibiarkan kosong hingga
 * ditetapkan oleh Admin saat pendaftaran disetujui.
 */
#[Title('Tambah Data Anak')]
class AnakBuat extends Component
{
    #[Locked]
    public int $pendaftaranId;

    public string $nama_lengkap = '';

    public string $tanggal_lahir = '';

    public string $jenis_kelamin = '';

    public function mount(int $pendaftaran): void
    {
        $p = $this->pendaftaranDraftMilikSendiri($pendaftaran);

        $this->pendaftaranId = $p->id;

        if ($p->anak !== null) {
            $this->redirectRoute('orang-tua.pendaftaran.detail', $p);
        }
    }

    /** Pendaftaran milik orang tua lain atau yang sudah bukan Draft diperlakukan seolah tidak ada. */
    protected function pendaftaranDraftMilikSendiri(int $id): Pendaftaran
    {
        return Pendaftaran::query()
            ->where('orang_tua_id', auth()->id())
            ->where('status', 'draft')
            ->with(['paketLayanan:id,nama,harga', 'anak:id,pendaftaran_id'])
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(array_keys(Anak::JENIS_KELAMIN))],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap anak wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap anak maksimal 100 karakter.',
            'tanggal_lahir.required' => 'Tanggal lahir anak wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin anak.',
            'jenis_kelamin.in' => 'Pilih jenis kelamin Laki-laki atau Perempuan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap anak',
            'tanggal_lahir' => 'tanggal lahir',
            'jenis_kelamin' => 'jenis kelamin',
        ];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola data anak'), 403);

        $this->nama_lengkap = trim($this->nama_lengkap);

        $data = $this->validate();

        $pendaftaran = $this->pendaftaranDraftMilikSendiri($this->pendaftaranId);

        $tersimpan = DB::transaction(function () use ($pendaftaran, $data): bool {
            $terkunci = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->where('orang_tua_id', auth()->id())
                ->where('status', 'draft')
                ->lockForUpdate()
                ->first();

            if ($terkunci === null || Anak::withTrashed()->where('pendaftaran_id', $terkunci->id)->exists()) {
                return false;
            }

            Anak::create([
                'pendaftaran_id' => $terkunci->id,
                'orang_tua_id' => auth()->id(),
                'kelompok_usia_id' => null,
                'nama_lengkap' => $data['nama_lengkap'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'status' => 'menunggu',
            ]);

            return true;
        });

        if (! $tersimpan) {
            $this->addError('nama_lengkap', 'Data anak untuk pendaftaran ini sudah diisi atau pendaftaran tidak lagi berstatus Draft.');

            return;
        }

        session()->flash('sukses', "Data anak {$data['nama_lengkap']} berhasil ditambahkan. Kelompok usia akan ditetapkan Admin saat verifikasi.");

        $this->redirectRoute('orang-tua.pendaftaran.detail', $pendaftaran);
    }

    public function render(): View
    {
        return view('livewire.orang-tua.anak-buat', [
            'pendaftaran' => $this->pendaftaranDraftMilikSendiri($this->pendaftaranId),
            'jenisKelaminList' => Anak::JENIS_KELAMIN,
        ]);
    }
}
