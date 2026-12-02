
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
                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ route('admin.menu-makan.ubah', $menu->id) }}"
                                    class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5"
                                >
                                    Ubah
                                </a>

                                <button
                                    type="button"
                                    wire:click="konfirmasiHapus({{ $menu->id }})"
                                    class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-coral px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5"
                                >
                                    Hapus
                                </button>
                            </div>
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
    {{-- Modal konfirmasi hapus --}}
@if ($menuMakanIdToDelete)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <div class="w-full max-w-lg rounded-ta border-[1.5px] border-ink bg-paper p-7">
            <h2 class="mb-3 text-2xl font-bold">
                Hapus Menu Makan?
            </h2>

            <p class="mb-7 text-muted">
                Apakah kamu yakin ingin menghapus menu makan ini?
                Menu yang dihapus tidak dapat dikembalikan.
            </p>

            <div class="flex justify-end gap-3">
                <button
                    type="button"
                    wire:click="batalHapus"
                    class="rounded-ta border-[1.5px] border-ink bg-paper px-5 py-3 text-sm font-semibold"
                >
                    Batal
                </button>

                <button
                    type="button"
                    wire:click="hapus"
                    wire:loading.attr="disabled"
                    class="rounded-ta border-[1.5px] border-ink bg-coral px-5 py-3 text-sm font-semibold"
                >
                    <span wire:loading.remove wire:target="hapus">
                        Ya, Hapus
                    </span>
                    <span wire:loading wire:target="hapus">
                        Menghapus...
                    </span>
                </button>
            </div>
        </div>
    </div>
@endif
</div>
