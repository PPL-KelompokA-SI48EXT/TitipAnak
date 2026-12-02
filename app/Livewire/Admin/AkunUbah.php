<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-02c: Admin mengubah akun (email, peran, status aktif atau nonaktif)
 * agar akses pengguna tetap sesuai.
 */
#[Title('Ubah Akun Pengguna')]
class AkunUbah extends Component
{
    #[Locked]
    public int $userId;

    public string $nama = '';

    public string $email = '';

    public string $role = '';

    public bool $aktif = true;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(User $user): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $this->userId = $user->id;
        $this->nama = $user->nama;
        $this->email = $user->email;
        $this->role = $user->getRoleNames()->first() ?? '';
        $this->aktif = (bool) $user->aktif;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $roles = array_keys(config('titipanak.roles', []));

        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('pengguna', 'email')->ignore($this->userId),
            ],
            'role' => ['required', 'string', Rule::in($roles)],
            'aktif' => ['boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'nama' => 'nama lengkap',
            'email' => 'alamat email',
            'role' => 'peran',
            'password' => 'kata sandi baru',
        ];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $data = $this->validate();

        $user = User::find($this->userId);
        if (! $user) {
            $this->akunHilang();

            return;
        }

        // Cegah admin menonaktifkan atau mencabut peran admin dari akunnya sendiri.
        if ($user->is(auth()->user())) {
            if (! $this->aktif) {
                $this->addError('aktif', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');

                return;
            }

            if ($data['role'] !== 'admin') {
                $this->addError('role', 'Anda tidak dapat mengubah peran akun admin yang sedang dipakai.');

                return;
            }
        }

        $atribut = [
            'nama' => trim($data['nama']),
            'email' => mb_strtolower(trim($data['email'])),
            'aktif' => $this->aktif,
        ];

        if (! empty($data['password'])) {
            $atribut['password'] = $data['password'];
        }

        $user->update($atribut);
        $user->syncRoles([$data['role']]);

        session()->flash('sukses', "Akun {$user->nama} berhasil diperbarui.");
        $this->redirectRoute('admin.akun.index');
    }

    private function akunHilang(): void
    {
        session()->flash('galat', 'Akun ini sudah dihapus, perubahan tidak disimpan.');
        $this->redirectRoute('admin.akun.index');
    }

    public function render(): View
    {
        $user = User::find($this->userId);
        if (! $user) {
            $this->akunHilang();

            return view('livewire.kosong');
        }

        return view('livewire.admin.akun-ubah', [
            'akunTarget' => $user,
            'roles' => config('titipanak.roles', []),
        ]);
    }
}
