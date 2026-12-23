<?php

namespace Tests\Browser\Probis;

use App\Models\User;
use Database\Seeders\PendaftaranSeeder;
use Laravel\Dusk\Browser;

/**
 * Probis 15: akun dan login.
 * Orang tua salah mengisi form daftar, login gagal, lalu berhasil daftar,
 * mengganti kata sandi dan profil. Admin menonaktifkan akun itu dan orang
 * tua tidak bisa masuk lagi.
 */
class AkunDanLoginTest extends ProbisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PendaftaranSeeder::class);
    }

    private function isiDaftar(Browser $browser, string $email, string $konfirmasi): void
    {
        $browser->visit('/register')
            ->type('#nama', 'Lina Marlina')
            ->type('#no_hp', '081355566677')
            ->type('#pekerjaan', 'Perawat')
            ->type('#kontak_darurat', 'Rudi 081344455566')
            ->type('#alamat', 'Jl. Anggrek No. 3, Bandung')
            ->type('#email', $email)
            ->type('#password', 'rahasia123')
            ->type('#password_confirmation', $konfirmasi)
            ->press('Daftar Akun');
    }

    public function test_daftar_gagal_lalu_berhasil_ganti_sandi_dan_akun_dinonaktifkan(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Form daftar dikirim kosong: browser menahan karena isian wajib kosong.
            $browser->visit('/register')
                ->press('Daftar Akun')
                ->pause(800)
                ->assertPathIs('/register');
            $this->assertTrue($browser->script("return document.querySelector('#nama').validity.valueMissing && document.querySelector('#email').validity.valueMissing;")[0]);

            // 2. Email sudah dipakai akun lain.
            $this->isiDaftar($browser, 'admin@titipanak.test', 'rahasia123');
            $browser->waitForText('already been taken')->assertPathIs('/register');

            // 3. Konfirmasi kata sandi tidak sama.
            $this->isiDaftar($browser, 'lina.marlina@contoh.test', 'salahketik');
            $browser->waitForText('confirmation')->assertPathIs('/register');

            // 4. Login dengan kata sandi salah ditolak dengan pesan jelas.
            $browser->visit('/login')
                ->type('#email', 'ortu2@titipanak.test')
                ->type('#password', 'bukan-sandinya')
                ->press('Masuk ke Akun')
                ->waitForText('Email atau kata sandi yang Anda masukkan salah')
                ->assertPathIs('/login');

            // 5. Daftar dengan benar.
            $this->isiDaftar($browser, 'lina.marlina@contoh.test', 'rahasia123');
            $browser->waitForLocation('/dashboard')->assertSee('Lina Marlina');

            // 6. Mengganti kata sandi di Akun Saya.
            $browser->visit('/orang-tua/akun')
                ->waitFor('#current_password')
                ->type('#current_password', 'rahasia123')
                ->type('#password', 'sandibaru456')
                ->type('#password_confirmation', 'sandibaru456')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Data akun Anda berhasil diperbarui');

            // 7. Mengubah profil.
            $browser->visit('/orang-tua/profil')
                ->waitFor('#no_hp')
                ->type('#no_hp', '081300011122')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('Profil Anda berhasil diperbarui');
            $this->keluar($browser);

            // 8. Kata sandi lama tidak berlaku lagi; yang baru berlaku.
            $browser->visit('/login')
                ->type('#email', 'lina.marlina@contoh.test')
                ->type('#password', 'rahasia123')
                ->press('Masuk ke Akun')
                ->waitForText('Email atau kata sandi yang Anda masukkan salah');
            $this->masuk($browser, 'lina.marlina@contoh.test', 'sandibaru456');
            $this->keluar($browser);

            // 9. Admin menonaktifkan akun itu.
            $lina = User::where('email', 'lina.marlina@contoh.test')->firstOrFail();
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/akun/'.$lina->id.'/ubah')
                ->waitFor('#aktif')
                ->click('#aktif')
                ->click('form[wire\\:submit="simpan"] button[type="submit"]')
                ->waitForText('berhasil diperbarui');
            $this->keluar($browser);

            // 10. Akun nonaktif tidak bisa masuk.
            $browser->visit('/login')
                ->type('#email', 'lina.marlina@contoh.test')
                ->type('#password', 'sandibaru456')
                ->press('Masuk ke Akun')
                ->waitForText('Akun Anda sedang dinonaktifkan')
                ->assertPathIs('/login');
        });
    }
}
