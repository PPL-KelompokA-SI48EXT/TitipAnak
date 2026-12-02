<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-02e: Orang Tua melakukan registrasi akun sendiri.
 */
#[Title('Daftar Akun Orang Tua')]
#[Layout('layouts.auth')]
class Register extends Component
{
    public string $nama = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('pengguna', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'password' => 'kata sandi',
        ];
    }

    public function register(): mixed
    {
        $data = $this->validate();

        $user = User::create([
            'nama' => trim($data['nama']),
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
            'aktif' => true,
            'terakhir_login' => now(),
        ]);

        $user->assignRole('orang_tua');

        Auth::login($user);
        session()->regenerate();
        session()->put('last_activity_at', now()->timestamp);

        return redirect()->intended(Login::redirectPathForUser($user));
    }

    public function render(): View
    {
        return view('livewire.auth.register');
    }
}
