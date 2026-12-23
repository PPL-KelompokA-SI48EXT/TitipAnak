<?php

namespace Tests\Browser\Probis;

use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PenggunaSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Dasar tes probis: setiap tes meniru orang sungguhan. Tidak ada pintasan
 * loginAs; semua masuk lewat form login, mengetik, mengklik, mengunggah
 * berkas, lalu keluar sebelum pindah peran. Database hanya berisi data
 * dasar (peran, akun staf, kelompok usia, paket), jadi data anak, tagihan,
 * jadwal, dan laporan harus lahir dari alur itu sendiri.
 */
abstract class ProbisTestCase extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(PenggunaSeeder::class);
        $this->seed(MasterDataSeeder::class);
    }

    protected function masuk(Browser $browser, string $email, string $sandi = 'password'): Browser
    {
        return $browser->visit('/login')
            ->type('#email', $email)
            ->type('#password', $sandi)
            ->press('Masuk ke Akun')
            ->waitForLocation('/dashboard')
            ->assertSee('Halo');
    }

    protected function keluar(Browser $browser): Browser
    {
        return $browser->click('header button[aria-haspopup="true"]')
            ->waitFor('form[action$="/logout"] button')
            ->click('form[action$="/logout"] button')
            ->waitUntil('window.location.pathname !== "/dashboard"')
            ->pause(500);
    }

    protected function folderUnduhan(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'dusk-unduhan');
    }

    protected function bersihkanUnduhan(): void
    {
        @mkdir($this->folderUnduhan(), 0777, true);
        foreach (glob($this->folderUnduhan().DIRECTORY_SEPARATOR.'*') ?: [] as $berkas) {
            @unlink($berkas);
        }
    }

    /** Menunggu berkas unduhan yang sudah selesai (bukan .crdownload) lalu mengembalikan path-nya. */
    protected function tungguUnduhan(string $ekstensi = 'pdf', int $detik = 15): string
    {
        for ($i = 0; $i < $detik * 4; $i++) {
            $ada = glob($this->folderUnduhan().DIRECTORY_SEPARATOR.'*.'.$ekstensi) ?: [];
            if ($ada !== [] && ! glob($this->folderUnduhan().DIRECTORY_SEPARATOR.'*.crdownload')) {
                return $ada[0];
            }
            usleep(250000);
        }

        $this->fail("Berkas .{$ekstensi} tidak terunduh dalam {$detik} detik.");
    }

    /** Mengisi input tanggal/waktu seperti pemilih bawaan browser, lalu memberi tahu Livewire. */
    protected function isiNilai(Browser $browser, string $selector, string $nilai): Browser
    {
        $browser->script("const el = document.querySelector('{$selector}'); el.value = '{$nilai}'; el.dispatchEvent(new Event('input', {bubbles: true})); el.dispatchEvent(new Event('change', {bubbles: true}));");

        return $browser->pause(400);
    }

    /** Data awal: pengasuh2 berjaga di kelompok Batita (id 2) hari ini. */
    protected function shiftHariIni(): void
    {
        \App\Models\JadwalShift::create([
            'pengasuh_id' => \App\Models\User::where('email', 'pengasuh2@titipanak.test')->value('id'),
            'kelompok_usia_id' => 2,
            'hari' => now()->dayOfWeekIso,
            'jam_mulai' => '06:00',
            'jam_selesai' => '20:00',
        ]);
    }

    /** Membuat berkas gambar kecil yang sah untuk diunggah. */
    protected function berkasGambar(string $nama): string
    {
        $dir = storage_path('app/dusk-berkas');
        @mkdir($dir, 0777, true);
        $path = $dir.DIRECTORY_SEPARATOR.$nama;
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        return $path;
    }
}
