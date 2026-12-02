@props(['menu', 'semua' => null])
{{-- Menu makan hari ini dari PBI-06 (data master Delita), dipakai di dashboard dan Kabar Hari Ini. --}}
@php
    $waktu = ['sarapan' => ['Sarapan', '🌅'], 'makan_siang' => ['Makan Siang', '🍽️'], 'camilan' => ['Camilan', '🍚']];
@endphp
<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper']) }} aria-labelledby="judul-menu-makan">
    <header class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-ink bg-mint px-4 py-3">
        <h2 id="judul-menu-makan" class="flex items-center gap-2 text-lg font-bold"><x-ikon e="🍽️" /> Menu makan hari ini</h2>
        @if ($semua)
            <a href="{{ $semua }}" class="text-sm font-semibold underline">Detail →</a>
        @endif
    </header>
    @if ($menu->isEmpty())
        <p class="px-4 py-6 text-center text-sm text-muted">Menu makan hari ini belum diisi Admin.</p>
    @else
        @foreach ($waktu as $kunci => [$label, $ikon])
            @php $m = $menu->get($kunci); @endphp
            <div class="flex items-start gap-3 border-t border-ink px-4 py-3 text-sm first:border-t-0" wire:key="menu-{{ $kunci }}">
                <span class="grid size-9 shrink-0 place-items-center rounded-full border-[1.5px] border-ink bg-cream" aria-hidden="true"><x-ikon :e="$ikon" /></span>
                <div class="min-w-0">
                    <span class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $label }}</span>
                    @if ($m)
                        <div class="font-bold">{{ $m->nama_menu }}</div>
                        @if ($m->deskripsi)<p class="line-clamp-2 text-muted">{{ $m->deskripsi }}</p>@endif
                    @else
                        <div class="text-muted">Belum diisi</div>
                    @endif
                </div>
            </div>
        @endforeach
    @endif
</section>
