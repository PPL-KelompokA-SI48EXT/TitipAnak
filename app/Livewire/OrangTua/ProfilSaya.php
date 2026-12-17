<?php

namespace App\Livewire\OrangTua;

use App\Models\Pendaftaran;
use App\Models\ProfilOrangTua;
use App\Models\User;
use App\Support\TagihanOtomatis;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-04b: Orang Tua melihat dan mengubah profilnya sendiri agar kontak darurat selalu benar.
 */
#[Title('Profil Saya')]
class ProfilSaya extends Component
{
    public string $nama_lengkap = '';

    public string $no_hp = '';

    public string $alamat = '';

    public string $pekerjaan = '';

    public string $kontak_darurat = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user && $user->hasRole('orang_tua'), 403);

        $profil = $user->profilOrangTua;

        $this->nama_lengkap = $profil?->nama_lengkap ?? $user->nama;
        $this->no_hp = (string) ($profil?->no_hp ?? '');
        $this->alamat = (string) ($profil?->alamat ?? '');
        $this->pekerjaan = (string) ($profil?->pekerjaan ?? '');
        $this->kontak_darurat = (string) ($profil?->kontak_darurat ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'min:10', 'max:20', 'regex:/^\+?[0-9][0-9\-\s]*$/'],
            'alamat' => ['required', 'string', 'max:500'],
            'pekerjaan' => ['required', 'string', 'max:100'],
            'kontak_darurat' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'no_hp' => 'no. HP',
            'alamat' => 'alamat',
            'pekerjaan' => 'pekerjaan',
            'kontak_darurat' => 'kontak darurat',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'no_hp.regex' => 'No. HP harus berupa angka (boleh diawali + atau dipisah tanda -).',
        ];
    }

    public function simpan(): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user && $user->hasRole('orang_tua'), 403);

        $data = $this->validate();

        ProfilOrangTua::updateOrCreate(
            ['pengguna_id' => $user->id],
            [
                'nama_lengkap' => trim($data['nama_lengkap']),
                'no_hp' => trim($data['no_hp']),
                'alamat' => trim($data['alamat']),
                'pekerjaan' => trim($data['pekerjaan']),
                'kontak_darurat' => trim($data['kontak_darurat']),
            ],
        );

        session()->flash('sukses', 'Profil Anda berhasil diperbarui.');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();

        TagihanOtomatis::terbitkanPerpanjanganJikaHabis((int) $user->id);

        $langganan = Pendaftaran::query()
            ->where('orang_tua_id', $user->id)
            ->with([
                'paketLayanan:id,nama,kelompok_usia_id,harga,durasi_hari',
                'paketLayanan.kelompokUsia:id,nama',
                'anak:id,pendaftaran_id,nama_lengkap,status',
                'tagihan' => fn ($q) => $q->orderByDesc('berlaku_sampai')->orderByDesc('id'),
            ])
            ->latest('id')
            ->get()
            ->map(function (Pendaftaran $pendaftaran) {
                $lunasTerakhir = $pendaftaran->tagihan
                    ->first(fn ($t) => $t->status === 'lunas' && $t->berlaku_sampai !== null);
                $belumLunas = $pendaftaran->tagihan->firstWhere('status', 'belum_lunas');

                $statusLangganan = 'menunggu';
                $labelDurasi = $pendaftaran->labelStatus();
                $badgeWarna = 'bg-yellow';
                $berlakuSampai = $lunasTerakhir?->berlaku_sampai;

                if ($berlakuSampai !== null) {
                    if ($berlakuSampai->gt(today())) {
                        $sisaHari = (int) today()->diffInDays($berlakuSampai);
                        $statusLangganan = 'aktif';
                        $labelDurasi = "Sisa langganan Anda {$sisaHari} hari lagi";
                        $badgeWarna = 'bg-mint';
                    } elseif ($berlakuSampai->isToday()) {
                        $statusLangganan = 'berakhir_hari_ini';
                        $labelDurasi = 'Masa langganan berakhir hari ini';
                        $badgeWarna = 'bg-yellow';
                    } else {
                        $statusLangganan = 'expired';
                        $labelDurasi = 'Langganan berakhir (expired)';
                        $badgeWarna = 'bg-coral';
                    }
                } elseif ($belumLunas !== null) {
                    $statusLangganan = 'menunggu_pembayaran';
                    $labelDurasi = 'Menunggu pembayaran tagihan';
                    $badgeWarna = 'bg-yellow';
                }

                return [
                    'pendaftaran_id' => $pendaftaran->id,
                    'nama_paket' => $pendaftaran->paketLayanan?->nama ?? '—',
                    'kelompok_usia' => $pendaftaran->paketLayanan?->kelompokUsia?->nama ?? 'Semua usia',
                    'harga' => (float) ($pendaftaran->paketLayanan?->harga ?? 0),
                    'durasi_hari' => (int) ($pendaftaran->paketLayanan?->durasi_hari ?? 30),
                    'nama_anak' => $pendaftaran->anak?->nama_lengkap ?? 'Belum diisi',
                    'status_langganan' => $statusLangganan,
                    'label_durasi' => $labelDurasi,
                    'badge_warna' => $badgeWarna,
                    'berlaku_sampai' => $berlakuSampai,
                    'ada_tagihan_belum_lunas' => $belumLunas !== null,
                ];
            });

        return view('livewire.orang-tua.profil-saya', [
            'profil' => $user->profilOrangTua()->first(),
            'langganan' => $langganan,
        ]);
    }
}
