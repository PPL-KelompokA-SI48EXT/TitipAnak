<?php

namespace App\Livewire\OrangTua;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-02f: Orang Tua melihat dan mengubah akunnya sendiri agar data login selalu terbaru.
 */
#[Title('Akun Saya')]
class AkunSaya extends Component
{
    public string $nama = '';

    public string $email = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        /** @var User $user */
        $user = auth()->user();
        abort_unless($user && $user->hasRole('orang_tua'), 403);

        $this->nama = $user->nama;
        $this->email = $user->email;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('pengguna', 'email')->ignore(auth()->id()),
            ],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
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
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ];
    }

    public function simpan(): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user && $user->hasRole('orang_tua'), 403);

        $data = $this->validate();

        $atribut = [
            'nama' => trim($data['nama']),
            'email' => mb_strtolower(trim($data['email'])),
        ];

        if (! empty($data['password'])) {
            $atribut['password'] = $data['password'];
        }

        $user->update($atribut);

        $this->reset('current_password', 'password', 'password_confirmation');
        session()->flash('sukses', 'Data akun Anda berhasil diperbarui.');
    }

    public function render(): View
    {
        return view('livewire.orang-tua.akun-saya', [
            'user' => auth()->user(),
        ]);
    }
}
