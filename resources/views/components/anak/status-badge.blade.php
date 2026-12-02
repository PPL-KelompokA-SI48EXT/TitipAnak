{{-- Badge status anak. Warna mengikuti docs/frontend-guideline.html bagian "Status". --}}
@props(['status'])

@php
    $warna = [
        'aktif' => 'bg-mint',
        'menunggu' => 'bg-yellow',
        'nonaktif' => 'bg-ink text-paper',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex w-fit items-center whitespace-nowrap rounded-full border border-ink px-3 py-1 text-xs font-semibold',
    $warna[$status] ?? 'bg-paper',
]) }}>
    {{ \App\Models\Anak::STATUS[$status] ?? $status }}
</span>
