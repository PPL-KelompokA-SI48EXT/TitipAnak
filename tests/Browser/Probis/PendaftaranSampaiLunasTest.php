<?php

namespace Tests\Browser\Probis;

use Laravel\Dusk\Browser;

/**
 * Probis 1: orang tua baru mendaftar sampai tagihan lunas.
 * Orang tua (daftar akun, pilih paket, isi data anak) -> Admin (setujui,
 * terbitkan tagihan) -> Orang tua (unggah bukti bayar) -> Admin (verifikasi)
 * -> Orang tua (melihat Lunas).
 */
class PendaftaranSampaiLunasTest extends ProbisTestCase
{
    public function test_orang_tua_baru_mendaftar_sampai_tagihan_lunas(): void
    {
        $bukti = $this->berkasGambar('bukti-transfer.png');
        $ktp = $this->berkasGambar('ktp-budi.png');

        $this->browse(function (Browser $browser) use ($bukti, $ktp) {
            // 1. Orang tua baru membuat akun sendiri.
            $browser->visit('/register')
                ->type('#nama', 'Siti Rahma')
                ->type('#no_hp', '081234567890')
                ->type('#pekerjaan', 'Guru')
                ->type('#kontak_darurat', 'Budi 081298765432')
                ->type('#alamat', 'Jl. Melati No. 5, Bandung')
                ->type('#email', 'siti.rahma@contoh.test')
                ->type('#password', 'rahasia123')
                ->type('#password_confirmation', 'rahasia123')
                ->press('Daftar Akun')
                ->waitForLocation('/dashboard')
                ->assertSee('Siti Rahma');

            // 2. Memilih paket layanan dan membuat pendaftaran (Draft).
            $browser->visit('/orang-tua/pendaftaran/buat')
                ->waitForText('Full Day')
                ->click('input[type="radio"][wire\\:model="paket_layanan_id"][value="1"]')
                ->press('Simpan')
                ->waitForText('Pendaftaran disimpan sebagai Draft')
                ->assertSee('Full Day');

            // 3. Melengkapi data anak; pendaftaran otomatis diajukan.
            $lahir = now()->subMonths(18)->toDateString();
            $browser->clickLink('Lihat status')
                ->waitForText('Tambah data anak')
                ->clickLink('Tambah data anak')
                ->waitFor('#nama_lengkap')
                ->type('#nama_lengkap', 'Alya Putri')
                ->script("const el = document.querySelector('#tanggal_lahir'); el.value = '{$lahir}'; el.dispatchEvent(new Event('input', {bubbles: true}));");
            $browser->click('input[type="radio"][wire\\:model="jenis_kelamin"]:first-of-type')
                ->press('Simpan')
                ->waitForText('Data anak Alya Putri berhasil ditambahkan')
                ->assertSee('Draft');

            // 3b. Mengisi catatan kesehatan anak.
            $browser->clickLink('Isi catatan kesehatan')
                ->waitFor('#riwayat_medis')
                ->type('#riwayat_medis', 'Pernah bronkitis ringan saat usia 1 tahun.')
                ->type('#alergi', 'Alergi susu sapi.')
                ->type('#pantangan_makanan', 'Tidak boleh produk susu sapi.')
                ->type('#catatan', 'Perlu dibangunkan pukul 14.00.')
                ->press('Simpan catatan kesehatan')
                ->waitForText('Catatan kesehatan Alya Putri berhasil disimpan');

            // 3c. Menambahkan penjemput terdaftar (foto identitas diunggah).
            $browser->visit('/orang-tua/pendaftaran')
                ->clickLink('Lihat status')
                ->waitFor('button[wire\\:click="bukaModalPenjemput"]')
                ->click('button[wire\\:click="bukaModalPenjemput"]')
                ->waitFor('#penjemput_nama_lengkap')
                ->type('#penjemput_nama_lengkap', 'Budi Santoso')
                ->type('#penjemput_hubungan', 'Ayah')
                ->type('#penjemput_no_hp', '081298765432')
                ->attach('#penjemput_foto_identitas', $ktp)
                ->pause(1500)
                ->click('button[wire\\:target="simpanPenjemput"][type="submit"]')
                ->waitForText('Penjemput berhasil ditambahkan')
                ->assertSee('Menunggu Verifikasi');

            $this->keluar($browser);

            // 4. Admin memeriksa pendaftaran, menetapkan kelompok usia, menyetujui.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/pendaftaran')
                ->waitForText('Alya Putri')
                ->clickLink('Periksa')
                ->waitFor('#kelompok_usia_id')
                ->select('#kelompok_usia_id', '2')
                ->press('Setujui')
                ->waitForText('disetujui. Anak sekarang aktif di kelompok Batita');

            // 5. Admin menerbitkan tagihan untuk pendaftaran yang disetujui.
            $browser->visit('/admin/tagihan')
                ->waitFor('[id^="terbitkan-tagihan-"]')
                ->click('[id^="terbitkan-tagihan-"]')
                ->waitFor('button[wire\\:click="terbitkan"]')
                ->click('button[wire\\:click="terbitkan"]')
                ->waitForText('Tagihan berhasil diterbitkan')
                ->assertSee('Belum Lunas');

            $this->keluar($browser);

            // 6. Orang tua melihat tagihan dan mengunggah bukti pembayaran.
            $this->masuk($browser, 'siti.rahma@contoh.test', 'rahasia123');
            $browser->visit('/orang-tua/tagihan')
                ->waitFor('[id^="unggah-bukti-"]')
                ->click('[id^="unggah-bukti-"]')
                ->waitFor('#buktiPembayaran')
                ->attach('#buktiPembayaran', $bukti)
                ->pause(1500)
                ->click('button[wire\\:target="unggahBukti"][type="submit"]')
                ->waitForText('Bukti pembayaran berhasil diunggah');

            $this->keluar($browser);

            // 7. Admin memverifikasi pembayaran; tagihan otomatis Lunas.
            $this->masuk($browser, 'admin@titipanak.test');
            $browser->visit('/admin/tagihan')
                ->waitFor('[id^="verifikasi-pembayaran-"]')
                ->click('[id^="verifikasi-pembayaran-"]')
                ->waitFor('button[wire\\:target="verifikasiPembayaran"][type="submit"]')
                ->click('button[wire\\:target="verifikasiPembayaran"][type="submit"]')
                ->waitForText('Pembayaran berhasil diverifikasi')
                ->assertSee('Lunas');

            $this->keluar($browser);

            // 8. Orang tua melihat tagihannya sudah Lunas.
            $this->masuk($browser, 'siti.rahma@contoh.test', 'rahasia123');
            $browser->visit('/orang-tua/tagihan')
                ->waitForText('Lunas')
                ->assertDontSee('Unggah Bukti');
        });
    }
}
