<?php

namespace App\Livewire\Auth;

use App\Models\PaketLayanan;
use App\Models\ProfilOrangTua;
use App\Models\User;
use App\Support\AturanProfil;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * PBI-02e & PBI-04a: Orang Tua melakukan registrasi akun sendiri sekaligus mengisi profil.
 */
#[Title('Daftar Akun Orang Tua')]
#[Layout('layouts.auth')]
class Register extends Component
{
    public string $nama = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $no_hp = '';

    public string $alamat = '';

    public string $pekerjaan = '';

    public string $kontak_darurat = '';

    public function mount(): void
    {
        $paketId = request()->query('paket');

        if (is_numeric($paketId) && PaketLayanan::query()->where('aktif', true)->whereKey((int) $paketId)->exists()) {
            session()->put('paket_pilihan_id', (int) $paketId);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('pengguna', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ] + AturanProfil::rulesOrangTua(denganNamaLengkap: false);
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
        ] + AturanProfil::attributesOrangTua();
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return AturanProfil::messages();
    }

    public function register(): mixed
    {
        $data = $this->validate();

        $user = DB::transaction(function () use ($data): User {
            $nama = trim($data['nama']);

            $user = User::create([
                'nama' => $nama,
                'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'],
                'aktif' => true,
                'terakhir_login' => now(),
            ]);

            $user->assignRole('orang_tua');

            ProfilOrangTua::create([
                'pengguna_id' => $user->id,
                'nama_lengkap' => $nama,
                'no_hp' => trim($data['no_hp']),
                'alamat' => trim($data['alamat']),
                'pekerjaan' => trim($data['pekerjaan']),
                'kontak_darurat' => trim($data['kontak_darurat']),
            ]);

            return $user;
        });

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
