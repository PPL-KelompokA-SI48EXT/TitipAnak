<?php

namespace App\Livewire\Admin;

use App\Models\ProfilPengasuh;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-03c: Admin mengubah profil pengasuh jika ada perubahan data.
 */
#[Title('Ubah Profil Pengasuh')]
class ProfilPengasuhUbah extends Component
{
    #[Locked]
    public int $penggunaId;

    public string $nama_lengkap = '';

    public string $no_hp = '';

    public string $alamat = '';

    public string $tanggal_bergabung = '';

    public function mount(ProfilPengasuh $profilPengasuh): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $this->penggunaId = $profilPengasuh->pengguna_id;
        $this->nama_lengkap = $profilPengasuh->nama_lengkap;
        $this->no_hp = $profilPengasuh->no_hp;
        $this->alamat = (string) ($profilPengasuh->alamat ?? '');
        $this->tanggal_bergabung = $profilPengasuh->tanggal_bergabung?->toDateString() ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'min:10', 'max:20', 'regex:/^\+?[0-9][0-9\-\s]*$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_bergabung' => ['required', 'date'],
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
            'tanggal_bergabung' => 'tanggal bergabung',
        ];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $data = $this->validate();

        $profil = ProfilPengasuh::find($this->penggunaId);
        if (! $profil) {
            $this->profilHilang();

            return;
        }

        $profil->update([
            'nama_lengkap' => trim($data['nama_lengkap']),
            'no_hp' => trim($data['no_hp']),
            'alamat' => trim((string) ($data['alamat'] ?? '')) ?: null,
            'tanggal_bergabung' => $data['tanggal_bergabung'],
        ]);

        session()->flash('sukses', "Profil pengasuh {$profil->nama_lengkap} berhasil diperbarui.");
        $this->redirectRoute('admin.profil-pengasuh.index');
    }

    private function profilHilang(): void
    {
        session()->flash('galat', 'Profil pengasuh ini sudah dihapus, perubahan tidak disimpan.');
        $this->redirectRoute('admin.profil-pengasuh.index');
    }

    public function render(): View
    {
        $profil = ProfilPengasuh::with('pengguna:id,nama,email')->find($this->penggunaId);
        if (! $profil) {
            $this->profilHilang();

            return view('livewire.kosong');
        }

        return view('livewire.admin.profil-pengasuh-ubah', [
            'profilTarget' => $profil,
        ]);
    }
}
