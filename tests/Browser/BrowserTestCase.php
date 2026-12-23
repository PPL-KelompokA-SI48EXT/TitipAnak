<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Dasar tes E2E: tiap tes memakai database Dusk yang dimigrasi ulang dan
 * di-seed (akun contoh memakai kata sandi "password").
 */
abstract class BrowserTestCase extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    protected function akun(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /**
     * Masuk sebagai akun seed lalu buka halaman dan pastikan teks tampil.
     */
    protected function bukaSebagai(string $email, string $path, string $teks): void
    {
        $this->browse(function (Browser $browser) use ($email, $path, $teks) {
            $browser->loginAs($this->akun($email))
                ->visit($path)
                ->assertPathIs($path)
                ->waitForText($teks)
                ->assertSee($teks);
        });
    }

    /**
     * Pastikan halaman milik peran lain ditolak (403).
     */
    protected function ditolakSebagai(string $email, string $path): void
    {
        $this->browse(function (Browser $browser) use ($email, $path) {
            $browser->loginAs($this->akun($email))
                ->visit($path)
                ->assertSee('403');
        });
    }
}
