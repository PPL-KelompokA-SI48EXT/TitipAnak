<?php

namespace App\Livewire\Admin;

use App\Models\ProfilOrangTua;
use App\Models\User;
use App\Support\AturanProfil;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-04c: Admin membuatkan profil untuk orang tua yang mendaftar langsung di tempat.
 */
#[Title('Tambah Profil Orang Tua')]
class ProfilOrangTuaBuat extends Component
{
    public string $pengguna_id = '';

    public string $nama_lengkap = '';

    public string $no_hp = '';

    public string $alamat = '';

    public string $pekerjaan = '';

    public string $kontak_darurat = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);
    }

    public function updatedPenggunaId(string $value): void
    {
        if ($value === '' || $this->nama_lengkap !== '') {
            return;
        }

        $nama = User::role('orang_tua')->whereKey($value)->value('nama');
        if ($nama) {
            $this->nama_lengkap = $nama;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'pengguna_id' => [
                'required',
                'integer',
                Rule::unique('profil_orang_tua', 'pengguna_id'),
                fn (string $attribute, mixed $value, \Closure $fail) => User::role('orang_tua')->whereKey($value)->exists()
                    ?: $fail('Pilih akun orang tua yang valid.'),
            ],
        ] + AturanProfil::rulesOrangTua();
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['pengguna_id' => 'akun orang tua'] + AturanProfil::attributesOrangTua();
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return AturanProfil::messages();
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $data = $this->validate();

        $profil = ProfilOrangTua::create([
            'pengguna_id' => (int) $data['pengguna_id'],
            'nama_lengkap' => trim($data['nama_lengkap']),
            'no_hp' => trim($data['no_hp']),
            'alamat' => trim($data['alamat']),
            'pekerjaan' => trim($data['pekerjaan']),
            'kontak_darurat' => trim($data['kontak_darurat']),
        ]);

        $this->reset('pengguna_id', 'nama_lengkap', 'no_hp', 'alamat', 'pekerjaan', 'kontak_darurat');

        session()->flash('sukses', "Profil orang tua {$profil->nama_lengkap} berhasil ditambahkan.");
    }

    public function render(): View
    {
        $akunOrangTua = User::role('orang_tua')
            ->whereDoesntHave('profilOrangTua')
            ->orderBy('nama')
            ->get(['id', 'nama', 'email']);

        return view('livewire.admin.profil-orang-tua-buat', [
            'akunOrangTua' => $akunOrangTua,
        ]);
    }
}
