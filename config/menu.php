<?php

/*
|--------------------------------------------------------------------------
| Menu sidebar
|--------------------------------------------------------------------------
|
| Item tampil jika pengguna punya permission Spatie yang tertulis
| (permission null = semua pengguna yang login). Item dengan route null atau
| route yang belum ada tampil nonaktif dengan label "Segera".
| Saat sebuah PBI selesai, cukup isi nama route-nya di sini.
|
| Submenu: ganti 'route' pada item dengan 'children' => [['label' => ..., 'route' => ...], ...].
| Item induk hanya membuka/menutup submenu dan mengikuti 'permission' miliknya;
| tiap anak boleh punya 'permission' sendiri (bawaan: ikut induk).
|
*/

return [
    [
        'group' => 'Umum',
        'items' => [
            ['label' => 'Dashboard', 'icon' => '🏠', 'route' => 'dashboard', 'permission' => null],
        ],
    ],
    [
        'group' => 'Admin',
        'items' => [
            ['label' => 'Akun Pengguna', 'icon' => '👥', 'route' => null, 'permission' => 'kelola akun'],
            ['label' => 'Paket Layanan', 'icon' => '📦', 'route' => 'admin.paket-layanan.index', 'permission' => 'kelola master data'],
            ['label' => 'Pendaftaran', 'icon' => '📝', 'route' => 'admin.pendaftaran.index', 'permission' => 'verifikasi pendaftaran'],
            ['label' => 'Tagihan & Pembayaran', 'icon' => '💳', 'route' => 'admin.tagihan.index', 'permission' => 'kelola tagihan'],
            [
                'label' => 'Jadwal Shift', 'icon' => '🗓️', 'permission' => 'kelola jadwal',
                'children' => [
                    ['label' => 'Kelola Jadwal Shift', 'route' => 'admin.jadwal-shift.buat'],
                    ['label' => 'Lihat Jadwal Shift', 'route' => 'admin.jadwal-shift.index'],
                ],
            ],
            [
                'label' => 'Kelola Kelompok Usia',
                'icon' => '🧒',
                'permission' => 'kelola master data',
                'children' => [
                    [
                        'label' => 'Lihat Kelompok Usia',
                        'route' => 'admin.kelompok-usia.index',
                    ],
                    [
                        'label' => 'Tambah Kelompok Usia',
                        'route' => 'admin.kelompok-usia.buat',
                    ],
                ],
            ],

            [
                'label' => 'Kelola Menu Makan',
                'icon' => '🍱',
                'permission' => 'kelola master data',
                'children' => [
                    [
                        'label' => 'Lihat Daftar Menu Makan',
                        'route' => 'admin.menu-makan.index',
                    ],
                    [
                        'label' => 'Tambah Menu Makan',
                        'route' => 'admin.menu-makan.buat',
                    ],
                ],
            ],
            
            ['label' => 'Pengumuman', 'icon' => '📣', 'route' => 'admin.pengumuman.index', 'permission' => 'kelola pengumuman'],
        ],
    ],
    [
        'group' => 'Pengasuh',
        'items' => [
            ['label' => 'Jadwal Saya', 'icon' => '🗓️', 'route' => 'pengasuh.jadwal-saya', 'permission' => 'lihat jadwal sendiri'],
            ['label' => 'Menu Makan Hari Ini', 'icon' => '🍱', 'route' => 'pengasuh.menu-makan-hari-ini', 'permission' => 'lihat jadwal sendiri'],
            ['label' => 'Pengumuman', 'icon' => '📣', 'route' => 'pengasuh.pengumuman.index', 'permission' => 'lihat pengumuman pengasuh'],
            ['label' => 'Presensi', 'icon' => '✅', 'route' => null, 'permission' => 'presensi anak'],
            ['label' => 'Laporan Harian', 'icon' => '📒', 'route' => null, 'permission' => 'buat laporan harian'],
            ['label' => 'Laporan Insiden', 'icon' => '🚑', 'route' => null, 'permission' => 'buat laporan insiden'],
            ['label' => 'Penilaian Bulanan', 'icon' => '📈', 'route' => null, 'permission' => 'buat penilaian bulanan'],
            ['label' => 'Penjemput Terdaftar', 'icon' => '🚸', 'route' => 'pengasuh.penjemput.index', 'permission' => 'validasi izin penjemputan'],
            ['label' => 'Izin Penjemputan', 'icon' => '🪪', 'route' => null, 'permission' => 'validasi izin penjemputan'],
        ],
    ],
    [
        'group' => 'Orang Tua',
        'items' => [
            ['label' => 'Paket Layanan', 'icon' => '📦', 'route' => 'orang-tua.paket-layanan.index', 'permission' => 'kelola pendaftaran sendiri'],
            ['label' => 'Pendaftaran', 'icon' => '📝', 'route' => 'orang-tua.pendaftaran.index', 'permission' => 'kelola pendaftaran sendiri'],
            ['label' => 'Data Anak', 'icon' => '🧒', 'route' => null, 'permission' => 'kelola data anak'],
            ['label' => 'Tagihan', 'icon' => '💳', 'route' => 'orang-tua.tagihan.index', 'permission' => 'bayar tagihan'],
            ['label' => 'Penjemput', 'icon' => '🚸', 'route' => 'orang-tua.penjemput.index', 'permission' => 'kelola penjemput'],
            ['label' => 'Izin Penjemputan', 'icon' => '🪪', 'route' => null, 'permission' => 'ajukan izin penjemputan'],
            ['label' => 'Laporan Anak', 'icon' => '📒', 'route' => null, 'permission' => 'lihat laporan anak'],
            ['label' => 'Pengumuman', 'icon' => '📣', 'route' => 'orang-tua.pengumuman.index', 'permission' => 'lihat pengumuman orang tua'],
        ],
    ],
];
