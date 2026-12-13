# TitipAnak

Aplikasi web untuk layanan penitipan anak (daycare). Orang tua dapat menitipkan anak, sementara pengelola mengatur pengasuh dan jadwal shift agar anak selalu terpantau.

## Fitur Singkat

- **Manajemen jadwal shift pengasuh**: buat, lihat, cari, dan filter jadwal.
- **Tampilan kalender**: jadwal shift ditampilkan per minggu dan per bulan.
- **Kelompok usia**: anak dikelompokkan berdasarkan rentang usia.
- **Jadwal kegiatan** per kelompok usia (admin) dan tampilan harian untuk pengasuh.
- **Presensi anak**: satu halaman berisi kehadiran hari ini; check-in dan check-out (dengan pencocokan Penjemput Terdaftar/izin penjemputan) dibuka sebagai dialog dari kartu anak.
- **Rekap kehadiran** untuk admin dengan filter, ringkasan per anak, dan penghapusan beralasan yang tercatat di log.
- **Jadwal Anak** untuk orang tua: pengasuh yang menjaga hari ini dan kegiatan harian anak.
- **Kabar Hari Ini** untuk orang tua: status kehadiran anak, kegiatan berlangsung, dan nama penjemput.
- **Hak akses per peran** menggunakan Spatie Laravel Permission.

Stack: Laravel 13, Livewire 4, Spatie Laravel Permission. Panduan pemasangan ada di [instalasi.md](instalasi.md), skenario demo di [docs/skenario-demo.md](docs/skenario-demo.md). Jalankan tes dengan `php artisan test`. Zona waktu bawaan `Asia/Jakarta` (ubah lewat `APP_TIMEZONE`).

## Anggota Kelompok

| NIM | Nama |
|---|---|
| 102022580058 | ABDURRAHMAN BAASYIR |
| 102022580045 | DELITA NOOR IFTITAH |
| 102022580036 | FADLI MUHAMMAD ARSYI |
| 102022580054 | FARIS DWI RAMADHAN |
| 102022580011 | RAIHAN MUHAMAD SYAWAL |
| 102022680024 | STEPHAN YOFANDHIKA PRASETYO |
