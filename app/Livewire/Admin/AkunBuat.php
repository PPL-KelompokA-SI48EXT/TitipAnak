<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-02a: Admin membuat akun Pengasuh dan Orang Tua agar mereka bisa masuk ke sistem.
 */
#[Title('Buat Akun Pengguna')]
class AkunBuat extends Component
{
    public string $nama = '';

    public string $email = '';

    public string $role = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $aktif = true;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('pengguna', 'email')],
            'role' => ['required', 'string', Rule::in(['pengasuh', 'orang_tua'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'aktif' => ['boolean'],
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
            'password' => 'kata sandi',
        ];
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $data = $this->validate();

        $user = User::create([
            'nama' => trim($data['nama']),
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
            'aktif' => $this->aktif,
        ]);

        $user->assignRole($data['role']);

        $labelPeran = config("titipanak.roles.{$data['role']}.label", $data['role']);

        $this->reset('nama', 'email', 'role', 'password', 'password_confirmation');
        $this->aktif = true;

        session()->flash('sukses', "Akun {$labelPeran} untuk {$user->nama} berhasil dibuat.");
    }

    public function render(): View
    {
        return view('livewire.admin.akun-buat', [
            'peranList' => [
                'pengasuh' => config('titipanak.roles.pengasuh.label', 'Pengasuh'),
                'orang_tua' => config('titipanak.roles.orang_tua.label', 'Orang Tua'),
            ],
        ]);
    }
}
