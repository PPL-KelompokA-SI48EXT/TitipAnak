@props(['pengumuman', 'semua'])
{{-- PK4-141 dan PK4-142: pengumuman terbit terbaru dari Admin (PBI-07) di dashboard Pengasuh dan Orang Tua. --}}
@if ($pengumuman !== null)
    <section {{ $attributes->merge(['class' => 'overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper']) }} aria-labelledby="judul-pengumuman">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-ink bg-yellow px-4 py-3">
            <h2 id="judul-pengumuman" class="flex items-center gap-2 text-lg font-bold"><x-ikon e="📣" /> Pengumuman</h2>
            <a href="{{ $semua }}" class="text-sm font-semibold underline">Semua →</a>
        </header>
        @forelse ($pengumuman as $p)
            <a href="{{ $semua }}" class="block border-t border-ink px-4 py-3 text-sm transition first:border-t-0 hover:bg-cream" wire:key="pengumuman-{{ $p->id }}">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2">
                    <b>{{ $p->judul }}</b>
                    <span class="text-xs text-muted">{{ $p->terbit_pada->isToday() ? 'Hari ini '.$p->terbit_pada->format('H:i') : $p->terbit_pada->translatedFormat('d M Y') }}</span>
                </div>
                <p class="mt-1 line-clamp-2 text-muted">{{ $p->isi }}</p>
            </a>
        @empty
            <p class="px-4 py-6 text-center text-sm text-muted">Belum ada pengumuman dari daycare.</p>
        @endforelse
    </section>
@endif
