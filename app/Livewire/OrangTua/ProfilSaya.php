<?php

namespace App\Livewire\OrangTua;

use App\Models\ProfilOrangTua;
use App\Models\User;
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
            'no_hp' => ['required', 'string', 'min:10', 'max:20'],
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

        return view('livewire.orang-tua.profil-saya', [
            'profil' => $user->profilOrangTua()->first(),
        ]);
    }
}
