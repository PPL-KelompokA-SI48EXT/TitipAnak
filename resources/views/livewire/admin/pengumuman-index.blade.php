<div class="grid gap-6">
    {{-- Header halaman --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Daftar Pengumuman</h1>
            <p class="text-muted">
                Daftar informasi yang sudah diterbitkan oleh Admin.
            </p>
        </div>

        <a
            href="{{ route('admin.pengumuman.buat') }}"
            class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold"
        >
            + Buat Pengumuman
        </a>
    </div>

    {{-- Daftar pengumuman --}}
    @forelse ($pengumuman as $item)
        <div class="grid gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h2 class="text-xl font-bold">
                    {{ $item->judul }}
                </h2>

                <div class="flex items-center gap-2">
                    <span class="rounded-ta border-[1.5px] border-ink bg-mint px-3 py-1 text-xs font-semibold">
                        Terbit
                    </span>

                    <a
                        href="{{ route('admin.pengumuman.ubah', $item->id) }}"
                        class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-3 py-1 text-xs font-semibold"
                    >
                        Ubah
                    </a>
                </div>
            </div>

            <p class="whitespace-pre-line text-sm leading-relaxed">
                {{ $item->isi }}
            </p>

            <div class="border-t-[1.5px] border-ink pt-3 text-xs text-muted">
                <p>
                    Diterbitkan:
                    {{ $item->terbit_pada?->format('d F Y, H:i') ?? '-' }}
                </p>
                <p>
                    Dibuat oleh:
                    {{ $item->pembuat?->nama ?? '-' }}
                </p>
            </div>
        </div>
    @empty
        <div class="rounded-ta border-[1.5px] border-ink bg-paper p-8 text-center">
            <p class="text-lg font-bold">Belum Ada Pengumuman</p>
            <p class="mt-2 text-sm text-muted">
                Belum ada pengumuman yang diterbitkan.
            </p>
        </div>
    @endforelse
</div>