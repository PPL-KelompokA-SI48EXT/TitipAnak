<?php

namespace App\Livewire\Admin;

use App\Models\ProfilOrangTua;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-04e: Admin mengubah profil orang tua jika ada kesalahan input.
 */
#[Title('Ubah Profil Orang Tua')]
class ProfilOrangTuaUbah extends Component
{
    #[Locked]
    public int $penggunaId;

    public string $nama_lengkap = '';

    public string $no_hp = '';

    public string $alamat = '';

    public string $pekerjaan = '';

    public string $kontak_darurat = '';

    public function mount(ProfilOrangTua $profilOrangTua): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $this->penggunaId = $profilOrangTua->pengguna_id;
        $this->nama_lengkap = $profilOrangTua->nama_lengkap;
        $this->no_hp = $profilOrangTua->no_hp;
        $this->alamat = (string) ($profilOrangTua->alamat ?? '');
        $this->pekerjaan = (string) ($profilOrangTua->pekerjaan ?? '');
        $this->kontak_darurat = (string) ($profilOrangTua->kontak_darurat ?? '');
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

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $data = $this->validate();

        $profil = ProfilOrangTua::find($this->penggunaId);
        if (! $profil) {
            $this->profilHilang();

            return;
        }

        $profil->update([
            'nama_lengkap' => trim($data['nama_lengkap']),
            'no_hp' => trim($data['no_hp']),
            'alamat' => trim($data['alamat']),
            'pekerjaan' => trim($data['pekerjaan']),
            'kontak_darurat' => trim($data['kontak_darurat']),
        ]);

        session()->flash('sukses', "Profil orang tua {$profil->nama_lengkap} berhasil diperbarui.");
        $this->redirectRoute('admin.profil-orang-tua.index');
    }

    private function profilHilang(): void
    {
        session()->flash('galat', 'Profil orang tua ini sudah dihapus, perubahan tidak disimpan.');
        $this->redirectRoute('admin.profil-orang-tua.index');
    }

    public function render(): View
    {
        $profil = ProfilOrangTua::with('pengguna:id,nama,email')->find($this->penggunaId);
        if (! $profil) {
            $this->profilHilang();

            return view('livewire.kosong');
        }

        return view('livewire.admin.profil-orang-tua-ubah', [
            'profilTarget' => $profil,
        ]);
    }
}
