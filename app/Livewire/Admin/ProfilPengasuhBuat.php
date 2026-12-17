<?php

namespace App\Livewire\Admin;

use App\Models\ProfilPengasuh;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-03a: Admin menambahkan profil pengasuh (nama, no. HP, alamat, tanggal bergabung).
 */
#[Title('Tambah Profil Pengasuh')]
class ProfilPengasuhBuat extends Component
{
    public string $pengguna_id = '';

    public string $nama_lengkap = '';

    public string $no_hp = '';

    public string $alamat = '';

    public string $tanggal_bergabung = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $this->tanggal_bergabung = today()->toDateString();
    }

    public function updatedPenggunaId(string $value): void
    {
        if ($value === '' || $this->nama_lengkap !== '') {
            return;
        }

        $nama = User::role('pengasuh')->whereKey($value)->value('nama');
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
                Rule::unique('profil_pengasuh', 'pengguna_id'),
                fn (string $attribute, mixed $value, \Closure $fail) => User::role('pengasuh')->whereKey($value)->exists()
                    ?: $fail('Pilih akun pengasuh yang valid.'),
            ],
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
            'pengguna_id' => 'akun pengasuh',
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

        $profil = ProfilPengasuh::create([
            'pengguna_id' => (int) $data['pengguna_id'],
            'nama_lengkap' => trim($data['nama_lengkap']),
            'no_hp' => trim($data['no_hp']),
            'alamat' => trim((string) ($data['alamat'] ?? '')) ?: null,
            'tanggal_bergabung' => $data['tanggal_bergabung'],
        ]);

        $this->reset('pengguna_id', 'nama_lengkap', 'no_hp', 'alamat');
        $this->tanggal_bergabung = today()->toDateString();

        session()->flash('sukses', "Profil pengasuh {$profil->nama_lengkap} berhasil ditambahkan.");
    }

    public function render(): View
    {
        $akunPengasuh = User::role('pengasuh')
            ->whereDoesntHave('profilPengasuh')
            ->orderBy('nama')
            ->get(['id', 'nama', 'email']);

        return view('livewire.admin.profil-pengasuh-buat', [
            'akunPengasuh' => $akunPengasuh,
        ]);
    }
}
