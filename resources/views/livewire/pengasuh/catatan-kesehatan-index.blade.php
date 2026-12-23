<div class="grid gap-6">
    <h1 class="text-4xl font-bold leading-tight">Catatan Kesehatan</h1>

    <label class="relative block">
        <span class="sr-only">Cari nama anak</span>
        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" aria-hidden="true"><x-ikon e="🔍" /></span>
        <input type="search" wire:model.live.debounce.300ms="q" placeholder="Cari nama anak…" autocomplete="off"
            class="w-full rounded-ta border-[1.5px] border-ink bg-paper py-2.5 pl-10 pr-3.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow">
    </label>

    @forelse ($anak as $a)
        @php $catatan = $a->catatanKesehatan; @endphp
        <article wire:key="catatan-kesehatan-{{ $a->id }}" class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="grid gap-1">
                    <h2 class="text-lg font-bold">{{ $a->nama_lengkap }}</h2>
                    <p class="text-sm text-muted">{{ $a->kelompokUsia?->nama }}</p>
                </div>
                <a href="{{ route('pengasuh.catatan-kesehatan.detail', $a) }}"
                    class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    aria-label="Lihat catatan kesehatan {{ $a->nama_lengkap }}">
                    Lihat rincian
                </a>
            </div>

            @if ($catatan === null)
                <p role="alert" class="flex items-center gap-2 rounded-ta border border-ink bg-yellow px-4 py-3 text-sm">
                    <span aria-hidden="true"><x-ikon e="⚠️" /></span>
                    Catatan kesehatan belum diisi.
                </p>
            @elseif ($catatan->tanpaKondisiKhusus())
                <p class="flex items-center gap-2 rounded-ta border border-ink bg-mint px-4 py-3 text-sm">
                    <span aria-hidden="true"><x-ikon e="✅" /></span>
                    Tidak ada kondisi khusus yang dicatat.
                </p>
            @else
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div class="grid content-start gap-1 rounded-ta border border-ink bg-coral p-4">
                        <dt class="font-bold">Alergi</dt>
                        <dd class="whitespace-pre-line break-words">{{ filled($catatan->alergi) ? $catatan->alergi : 'Tidak ada alergi tercatat.' }}</dd>
                    </div>
                    <div class="grid content-start gap-1 rounded-ta border border-ink bg-yellow p-4">
                        <dt class="font-bold">Pantangan makanan</dt>
                        <dd class="whitespace-pre-line break-words">{{ filled($catatan->pantangan_makanan) ? $catatan->pantangan_makanan : 'Tidak ada pantangan makanan tercatat.' }}</dd>
                    </div>
                </dl>
            @endif
        </article>
    @empty
        <p class="rounded-ta border-[1.5px] border-dashed border-ink bg-cream px-4 py-8 text-center text-sm">
            {{ trim($q) === ''
                ? 'Tidak ada anak aktif dalam kelompok shift Anda hari ini.'
                : 'Tidak ada anak asuhan Anda yang namanya cocok dengan pencarian.' }}
        </p>
    @endforelse
</div>
