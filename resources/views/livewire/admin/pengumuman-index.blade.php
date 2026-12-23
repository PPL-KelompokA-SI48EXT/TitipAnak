<div class="grid gap-6">
    {{-- Header halaman --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Daftar Pengumuman</h1>
            <p class="text-muted">
                Kelola pengumuman Draft dan Terbit.
            </p>
        </div>

        <a href="{{ route('admin.pengumuman.buat') }}"
            class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold">
            + Buat Pengumuman
        </a>
    </div>

    {{-- Notifikasi --}}
    @if (session()->has('sukses'))
        <div class="rounded-ta border-[1.5px] border-ink bg-mint p-4 text-sm font-semibold">
            {{ session('sukses') }}
        </div>
    @endif

    {{-- Tab Draft dan Terbit --}}
    <div class="grid grid-cols-2 gap-3">
        <button type="button" wire:click="pilihTab('draf')"
            class="rounded-ta border-[1.5px] border-ink px-4 py-3 text-sm font-bold {{ $tab === 'draf' ? 'bg-yellow' : 'bg-paper' }}">
            Draft ({{ $jumlahDraf }})
        </button>

        <button type="button" wire:click="pilihTab('terbit')"
            class="rounded-ta border-[1.5px] border-ink px-4 py-3 text-sm font-bold {{ $tab === 'terbit' ? 'bg-yellow' : 'bg-paper' }}">
            Terbit ({{ $jumlahTerbit }})
        </button>
    </div>

    {{-- Daftar pengumuman --}}
    @forelse ($pengumuman as $item)
        <div class="grid gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h2 class="text-xl font-bold">{{ $item->judul }}</h2>

                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.pengumuman.ubah', $item->id) }}"
                        class="rounded-ta border-[1.5px] border-ink bg-yellow px-3 py-1 text-xs font-semibold">
                        Ubah
                    </a>

                    <button type="button" wire:click="konfirmasiHapus({{ $item->id }})"
                        class="rounded-ta border-[1.5px] border-ink bg-coral px-3 py-1 text-xs font-semibold">
                        Hapus
                    </button>
                </div>
            </div>

            <p class="whitespace-pre-line text-sm leading-relaxed">{{ $item->isi }}</p>

            <div class="border-t-[1.5px] border-ink pt-3 text-xs text-muted">
                <p>
                    {{ $item->status === 'terbit' ? 'Diterbitkan:' : 'Dibuat:' }}
                    {{ $item->status === 'terbit' ? ($item->terbit_pada?->format('d F Y, H:i') ?? '-') : $item->created_at?->format('d F Y, H:i') }}
                </p>
                <p>Dibuat oleh: {{ $item->pembuat?->nama ?? '-' }}</p>
            </div>

            <div class="flex justify-end">
                <span class="rounded-ta border-[1.5px] border-ink px-3 py-1 text-xs font-semibold {{ $item->status === 'terbit' ? 'bg-mint' : 'bg-cream' }}">
                    {{ $item->status === 'terbit' ? 'Terbit' : 'Draft' }}
                </span>
            </div>
        </div>
    @empty
        <div class="rounded-ta border-[1.5px] border-ink bg-paper p-8 text-center">
            <p class="text-lg font-bold">
                Belum Ada Pengumuman {{ $tab === 'draf' ? 'Draft' : 'Terbit' }}
            </p>
            <p class="mt-2 text-sm text-muted">
                Belum ada pengumuman pada kategori ini.
            </p>
        </div>
    @endforelse

    {{-- Modal hapus --}}
    @if ($pengumumanIdToDelete)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
            <div class="w-full max-w-lg rounded-ta border-[1.5px] border-ink bg-paper p-6">
                <h2 class="text-2xl font-bold">Hapus Pengumuman?</h2>

                <p class="mt-3 text-sm leading-relaxed text-muted">
                    Apakah kamu yakin ingin menghapus pengumuman ini?
                    Pengumuman yang dihapus tidak dapat dikembalikan.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="batalHapus"
                        class="rounded-ta border-[1.5px] border-ink bg-paper px-5 py-3 text-sm font-semibold">
                        Batal
                    </button>

                    <button type="button" wire:click="hapus" wire:loading.attr="disabled"
                        class="rounded-ta border-[1.5px] border-ink bg-coral px-5 py-3 text-sm font-semibold">
                        <span wire:loading.remove wire:target="hapus">Ya, Hapus</span>
                        <span wire:loading wire:target="hapus">Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
