<div class="grid gap-6">
    {{-- Header halaman --}}
    <div>
        <h1 class="text-4xl font-bold leading-tight">Pengumuman</h1>
        <p class="text-muted">
            Informasi terbaru seputar kegiatan dan layanan daycare.
        </p>
    </div>

    {{-- Daftar pengumuman --}}
    @forelse ($pengumuman as $item)
        <div class="grid gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h2 class="text-xl font-bold">
                    {{ $item->judul }}
                </h2>

                <span class="rounded-ta border-[1.5px] border-ink bg-mint px-3 py-1 text-xs font-semibold">
                    Terbit
                </span>
            </div>

            <p class="whitespace-pre-line text-sm leading-relaxed">
                {{ $item->isi }}
            </p>

            <div class="border-t-[1.5px] border-ink pt-3 text-xs text-muted">
                <p>
                    Diterbitkan:
                    {{ $item->terbit_pada?->format('d F Y, H:i') ?? '-' }}
                </p>
            </div>
        </div>
    @empty
        <div class="rounded-ta border-[1.5px] border-ink bg-paper p-8 text-center">
            <p class="text-lg font-bold">Belum Ada Pengumuman</p>
            <p class="mt-2 text-sm text-muted">
                Belum ada pengumuman terbaru dari Admin.
            </p>
        </div>
    @endforelse
</div>
