<div class="relative" wire:poll.30s.keep-alive x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open"
        aria-label="Notifikasi kabar anak, {{ $jumlah }} belum dibaca"
        class="flex h-10 items-center gap-1.5 rounded-ta border-[1.5px] border-ink bg-paper px-2.5 text-sm font-semibold">
        <span aria-hidden="true">🔔</span>
        <span class="hidden sm:inline">Notifikasi</span>
        @if ($jumlah > 0)
            <span class="rounded-full border border-ink bg-yellow px-1.5 text-xs">{{ $jumlah }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak class="fixed inset-x-4 top-16 rounded-ta border-[1.5px] border-ink bg-paper p-3 sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-80">
        <h2 class="font-bold">Notifikasi kabar anak</h2>
        <ul class="mt-2 max-h-[60vh] divide-y divide-ink/20 overflow-y-auto">
            @forelse ($notifikasi as $item)
                <li wire:key="notifikasi-kabar-{{ $item->id }}">
                    <button type="button" wire:click="buka({{ $item->id }})" wire:loading.attr="disabled"
                        class="grid w-full gap-1 rounded px-2 py-2 text-left text-sm hover:bg-cream">
                        <span class="font-semibold">{{ $item->anak->nama_lengkap }} · {{ $item->judul }}</span>
                        <span class="text-xs text-muted">
                            @if ($item->dibaca_pada === null)<span class="font-bold text-ink">Baru · </span>@endif
                            {{ $item->laporan_insiden_id ? ($item->perkembangan ? 'Penting · Perkembangan · ' : 'Penting · Insiden · ') : 'Aktivitas · ' }}{{ $item->created_at->format('d/m H:i') }}
                        </span>
                    </button>
                </li>
            @empty
                <li class="py-2 text-sm text-muted">Belum ada notifikasi kabar anak.</li>
            @endforelse
        </ul>
    </div>
</div>
