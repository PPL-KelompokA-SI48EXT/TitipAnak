<?php

/*
|--------------------------------------------------------------------------
| Menu sidebar
|--------------------------------------------------------------------------
|
| Grup dikelompokkan per peran menurut kebiasaan kerja penggunanya, bukan per PBI:
| yang paling sering dibuka di atas, data master dan akun di bawah.
| Grup hanya tampil bila pengguna boleh membuka minimal satu item di dalamnya,
| jadi tiap peran otomatis hanya melihat grup miliknya.
|
| Item tampil jika pengguna punya permission Spatie yang tertulis
| (permission null = semua pengguna yang login). Item dengan route null atau
| route yang belum ada tampil nonaktif dengan label "Segera".
|
| 'aktif' (opsional): pola nama route yang ikut menandai item ini aktif, mis. 'admin.jadwal-shift.*'
| supaya item tetap tersorot di halaman tambah atau ubah.
|
| Submenu: ganti 'route' pada item dengan 'children' => [['label' => ..., 'route' => ...], ...].
| Pakai submenu hanya untuk halaman yang benar-benar berbeda; halaman "Tambah" cukup lewat tombol
| di halaman daftarnya.
|
*/

return [
    [
        'group' => null,
        'items' => [
            ['label' => 'Dashboard', 'icon' => '🏠', 'route' => 'dashboard', 'permission' => null],
        ],
    ],

    // ---------- Admin ----------
    [
        'group' => 'Pendaftaran & Keuangan',
        'items' => [
            ['label' => 'Pendaftaran', 'icon' => '📝', 'route' => 'admin.pendaftaran.index', 'aktif' => 'admin.pendaftaran.*', 'permission' => 'verifikasi pendaftaran'],
            ['label' => 'Data Anak', 'icon' => '🧒', 'route' => 'admin.anak.index', 'aktif' => 'admin.anak.*', 'permission' => 'verifikasi pendaftaran'],
            ['label' => 'Tagihan & Pembayaran', 'icon' => '💳', 'route' => 'admin.tagihan.index', 'aktif' => 'admin.tagihan.*', 'permission' => 'kelola tagihan'],
        ],
    ],
    [
        'group' => 'Operasional Harian',
        'items' => [
            ['label' => 'Jadwal Shift', 'icon' => '🗓️', 'route' => 'admin.jadwal-shift.index', 'aktif' => 'admin.jadwal-shift.*', 'permission' => 'kelola jadwal'],
            ['label' => 'Jadwal Kegiatan', 'icon' => '🧸', 'route' => 'admin.jadwal-kegiatan.index', 'aktif' => 'admin.jadwal-kegiatan.*', 'permission' => 'kelola jadwal'],
            ['label' => 'Menu Makan', 'icon' => '🍽️', 'route' => 'admin.menu-makan.index', 'aktif' => 'admin.menu-makan.*', 'permission' => 'kelola master data'],
            ['label' => 'Pengumuman', 'icon' => '📣', 'route' => 'admin.pengumuman.index', 'aktif' => 'admin.pengumuman.*', 'permission' => 'kelola pengumuman'],
        ],
    ],
    [
        'group' => 'Laporan',
        'items' => [
            ['label' => 'Rekap Kehadiran', 'icon' => '📊', 'route' => 'admin.kehadiran.rekap', 'permission' => 'lihat semua laporan'],
            ['label' => 'Laporan Insiden', 'icon' => '🚑', 'route' => 'admin.laporan-insiden.index', 'permission' => 'lihat semua laporan'],
            ['label' => 'Perkembangan Anak', 'icon' => '📈', 'route' => 'admin.laporan-perkembangan.index', 'aktif' => 'admin.laporan-perkembangan.*', 'permission' => 'lihat semua laporan'],
        ],
    ],
    [
        'group' => 'Data Master',
        'items' => [
            ['label' => 'Paket Layanan', 'icon' => '📦', 'route' => 'admin.paket-layanan.index', 'aktif' => 'admin.paket-layanan.*', 'permission' => 'kelola master data'],
            ['label' => 'Kelompok Usia', 'icon' => '👪', 'route' => 'admin.kelompok-usia.index', 'aktif' => 'admin.kelompok-usia.*', 'permission' => 'kelola master data'],
        ],
    ],
    [
        'group' => 'Pengguna',
        'items' => [
            ['label' => 'Akun Pengguna', 'icon' => '👥', 'route' => 'admin.akun.index', 'aktif' => 'admin.akun.*', 'permission' => 'kelola akun'],
            ['label' => 'Profil Pengasuh', 'icon' => '🧑‍🍼', 'route' => 'admin.profil-pengasuh.index', 'aktif' => 'admin.profil-pengasuh.*', 'permission' => 'kelola akun'],
            ['label' => 'Profil Orang Tua', 'icon' => '👨‍👩‍👧', 'route' => 'admin.profil-orang-tua.index', 'aktif' => 'admin.profil-orang-tua.*', 'permission' => 'kelola akun'],
        ],
    ],

    // ---------- Pengasuh ----------
    [
        'group' => 'Hari Ini',
        'items' => [
            ['label' => 'Presensi', 'icon' => '✅', 'route' => 'pengasuh.presensi', 'permission' => 'presensi anak'],
            ['label' => 'Kirim Kabar Anak', 'icon' => '📝', 'route' => 'pengasuh.kirim-kabar-anak', 'permission' => 'lihat jadwal sendiri'],
            ['label' => 'Jadwal Kegiatan', 'icon' => '🧸', 'route' => 'pengasuh.jadwal-kegiatan', 'permission' => 'lihat jadwal sendiri'],
            ['label' => 'Menu Makan', 'icon' => '🍽️', 'route' => 'pengasuh.menu-makan-hari-ini', 'permission' => 'lihat jadwal sendiri'],
        ],
    ],
    [
        'group' => 'Catatan Anak',
        'items' => [
            ['label' => 'Laporan Harian', 'icon' => '📒', 'route' => 'pengasuh.laporan-harian.index', 'permission' => 'buat laporan harian'],
            ['label' => 'Laporan Insiden', 'icon' => '🚑', 'route' => 'pengasuh.laporan-insiden.index', 'permission' => 'buat laporan insiden'],
            ['label' => 'Penilaian Bulanan', 'icon' => '📈', 'route' => 'pengasuh.penilaian-bulanan.index', 'permission' => 'buat penilaian bulanan'],
            ['label' => 'Catatan Kesehatan', 'icon' => '📋', 'route' => 'pengasuh.catatan-kesehatan.index', 'aktif' => 'pengasuh.catatan-kesehatan.*', 'permission' => 'lihat catatan kesehatan'],
        ],
    ],
    [
        'group' => 'Penjemputan',
        'items' => [
            ['label' => 'Izin Penjemputan', 'icon' => '🪪', 'route' => 'pengasuh.izin-penjemputan.index', 'permission' => 'validasi izin penjemputan'],
            ['label' => 'Penjemput Terdaftar', 'icon' => '🚸', 'route' => 'pengasuh.penjemput.index', 'permission' => 'validasi izin penjemputan'],
        ],
    ],
    [
        'group' => 'Jadwal & Info',
        'items' => [
            ['label' => 'Jadwal Saya', 'icon' => '🗓️', 'route' => 'pengasuh.jadwal-saya', 'permission' => 'lihat jadwal sendiri'],
            ['label' => 'Pengumuman', 'icon' => '📣', 'route' => 'pengasuh.pengumuman.index', 'permission' => 'lihat pengumuman pengasuh'],
        ],
    ],

    // ---------- Orang Tua ----------
    [
        'group' => 'Anak Saya',
        'items' => [
            ['label' => 'Kabar Hari Ini', 'icon' => '😊', 'route' => 'orang-tua.kabar-hari-ini', 'permission' => 'lihat jadwal anak'],
            ['label' => 'Jadwal Anak', 'icon' => '🧸', 'route' => 'orang-tua.jadwal-anak', 'permission' => 'lihat jadwal anak'],
            ['label' => 'Laporan Harian', 'icon' => '📒', 'route' => 'orang-tua.laporan-anak.index', 'permission' => 'lihat laporan anak'],
            ['label' => 'Perkembangan Anak', 'icon' => '📈', 'route' => 'orang-tua.laporan-perkembangan.index', 'permission' => 'lihat laporan anak'],
            ['label' => 'Data Anak', 'icon' => '🧒', 'route' => 'orang-tua.anak.index', 'aktif' => 'orang-tua.anak.*', 'permission' => 'kelola data anak'],
            ['label' => 'Catatan Kesehatan', 'icon' => '📋', 'route' => 'orang-tua.catatan-kesehatan.index', 'aktif' => 'orang-tua.catatan-kesehatan.*', 'permission' => 'kelola data anak'],
        ],
    ],
    [
        'group' => 'Pendaftaran & Pembayaran',
        'items' => [
            ['label' => 'Pendaftaran', 'icon' => '📝', 'route' => 'orang-tua.pendaftaran.index', 'aktif' => 'orang-tua.pendaftaran.*', 'permission' => 'kelola pendaftaran sendiri'],
            ['label' => 'Tagihan', 'icon' => '💳', 'route' => 'orang-tua.tagihan.index', 'aktif' => 'orang-tua.tagihan.*', 'permission' => 'bayar tagihan'],
            ['label' => 'Paket Layanan', 'icon' => '📦', 'route' => 'orang-tua.paket-layanan.index', 'permission' => 'kelola pendaftaran sendiri'],
        ],
    ],
    [
        'group' => 'Penjemputan',
        'items' => [
            ['label' => 'Penjemput Terdaftar', 'icon' => '🚸', 'route' => 'orang-tua.penjemput.index', 'permission' => 'kelola penjemput'],
            ['label' => 'Izin Penjemputan', 'icon' => '🪪', 'route' => 'orang-tua.izin-penjemputan.index', 'permission' => 'ajukan izin penjemputan'],
        ],
    ],
    [
        'group' => 'Info & Akun',
        'items' => [
            ['label' => 'Pengumuman', 'icon' => '📣', 'route' => 'orang-tua.pengumuman.index', 'permission' => 'lihat pengumuman orang tua'],
            ['label' => 'Akun Saya', 'icon' => '🔑', 'route' => 'orang-tua.akun', 'permission' => 'kelola pendaftaran sendiri'],
            ['label' => 'Profil Saya', 'icon' => '👤', 'route' => 'orang-tua.profil', 'permission' => 'kelola pendaftaran sendiri'],
        ],
    ],
];
