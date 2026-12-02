
<div class="grid gap-6">
    {{-- Judul halaman --}}
    <div>
        <h1 class="text-4xl font-bold leading-tight">Menu Makan Hari Ini</h1>
        <p class="text-muted">
            Daftar makanan yang perlu diberikan kepada anak hari ini.
        </p>
        <p class="mt-2 text-sm font-semibold">
            {{ now()->translatedFormat('l, d F Y') }}
        </p>
    </div>

    {{-- Daftar menu berdasarkan waktu makan --}}
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ([
            'sarapan' => 'Sarapan',
            'makan_siang' => 'Makan Siang',
            'camilan' => 'Camilan',
        ] as $waktu => $label)
            <div class="rounded-ta border-[1.5px] border-ink bg-paper p-5">
                <h2 class="mb-4 text-xl font-bold">{{ $label }}</h2>

                @if ($menuMakan->has($waktu))
                    <h3 class="text-lg font-semibold">
                        {{ $menuMakan[$waktu]->nama_menu }}
                    </h3>

                    <p class="mt-2 text-sm text-muted">
                        {{ $menuMakan[$waktu]->deskripsi ?: 'Tidak ada deskripsi menu.' }}
                    </p>
                @else
                    <p class="text-sm text-muted">
                        Belum ada menu untuk waktu makan ini.
                    </p>
                @endif
            </div>
        @endforeach
    </div>
</div>
