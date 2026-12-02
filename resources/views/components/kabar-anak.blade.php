@props(['kabar'])
@php($insiden = $kabar->laporan_insiden_id !== null)

<article class="grid gap-2 rounded-ta border-[1.5px] border-ink p-3 {{ $insiden ? 'bg-coral/35' : 'bg-lavender/40' }}">
    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
        <span class="rounded-full border border-ink bg-paper px-2 py-0.5">{{ $insiden ? ($kabar->perkembangan ? 'Penting · Perkembangan' : 'Penting · Insiden') : 'Aktivitas dicatat Pengasuh' }}</span>
        <time datetime="{{ $kabar->waktu_kejadian->toIso8601String() }}">{{ $kabar->waktu_kejadian->format('d/m/Y H:i') }}</time>
        @if ($kabar->pengasuh)<span>· {{ $kabar->pengasuh->nama }}</span>@endif
    </div>
    <h3 class="font-bold">{{ $kabar->judul }}</h3>
    @if ($kabar->kondisi)
        <div class="text-sm">
            <p class="font-semibold">Kondisi saat terakhir diperiksa</p>
            <p class="whitespace-pre-line break-words">{{ $kabar->kondisi }}</p>
        </div>
    @endif
    @if ($kabar->tindakan)
        <div class="text-sm">
            <p class="font-semibold">Tindakan Pengasuh</p>
            <p class="whitespace-pre-line break-words">{{ $kabar->tindakan }}</p>
        </div>
    @endif
    @if ($kabar->catatan)
        @if ($insiden)
            <details wire:ignore.self class="text-sm">
                <summary class="cursor-pointer font-semibold underline">{{ $kabar->perkembangan ? 'Lihat catatan perkembangan' : 'Lihat kronologi' }}</summary>
                <p class="mt-2 whitespace-pre-line break-words">{{ $kabar->catatan }}</p>
            </details>
        @else
            <p class="whitespace-pre-line break-words text-sm">{{ $kabar->catatan }}</p>
        @endif
    @endif
    @if ($kabar->path_foto)
        @if ($insiden)<details wire:ignore.self><summary class="cursor-pointer text-sm font-semibold underline">Lihat foto</summary>@endif
        <a href="{{ route('orang-tua.kabar-anak.foto', $kabar) }}" class="mt-1 block w-fit">
            <img src="{{ route('orang-tua.kabar-anak.foto', $kabar) }}" alt="Foto kabar {{ $kabar->judul }}"
                loading="lazy" class="max-h-64 rounded-ta border border-ink object-contain">
        </a>
        @if ($insiden)</details>@endif
    @endif
</article>
