
<div class="grid gap-6">
    {{-- Judul halaman --}}
    <div>
        <h1 class="text-4xl font-bold leading-tight">Daftar Menu Makan</h1>
        <p class="text-muted">
            Lihat dan periksa menu makanan yang sudah dijadwalkan.
        </p>
    </div>

    {{-- Notifikasi berhasil --}}
    @if (session()->has('sukses'))
        <div class="rounded-ta border-[1.5px] border-ink bg-mint p-4 text-sm font-semibold">
            {{ session('sukses') }}
        </div>
    @endif

    {{-- Tombol tambah menu --}}
    <div class="flex justify-end">
        <a
            href="{{ route('admin.menu-makan.buat') }}"
            class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5"
        >
            + Tambah Menu Makan
        </a>
    </div>

    {{-- Tabel daftar menu --}}
    <div class="overflow-x-auto rounded-ta border-[1.5px] border-ink bg-paper">
        <table class="w-full text-left text-sm">
            <thead class="bg-yellow">
                <tr>
                    <th class="border-b-[1.5px] border-ink px-4 py-3">No.</th>
                    <th class="border-b-[1.5px] border-ink px-4 py-3">Tanggal</th>
                    <th class="border-b-[1.5px] border-ink px-4 py-3">Waktu Makan</th>
                    <th class="border-b-[1.5px] border-ink px-4 py-3">Nama Menu</th>
                    <th class="border-b-[1.5px] border-ink px-4 py-3">Deskripsi</th>
                    <th class="border-b-[1.5px] border-ink px-4 py-3">Dibuat Oleh</th>
                    <th class="border-b-[1.5px] border-ink px-4 py-3">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($menuMakan as $menu)
                    <tr wire:key="menu-makan-{{ $menu->id }}" class="border-b border-ink/20 last:border-b-0">
                        <td class="px-4 py-3">
                            {{ $loop->iteration }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $menu->tanggal->translatedFormat('d F Y') }}
                        </td>
                        <td class="px-4 py-3">
                            @switch($menu->waktu_makan)
                                @case('sarapan')
                                    Sarapan
                                    @break
                                @case('makan_siang')
                                    Makan Siang
                                    @break
                                @case('camilan')
                                    Camilan
                                    @break
                                @default
                                    {{ $menu->waktu_makan }}
                            @endswitch
                        </td>
                        <td class="min-w-48 px-4 py-3 font-semibold">
                            {{ $menu->nama_menu }}
                        </td>
                        <td class="min-w-48 px-4 py-3">
                            {{ $menu->deskripsi ?: '-' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $menu->pembuat?->name ?? '-' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a
                                href="{{ route('admin.menu-makan.ubah', $menu->id) }}"
                                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5"
                            >
                                Ubah
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-muted">
                            Belum ada menu makan yang dijadwalkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
