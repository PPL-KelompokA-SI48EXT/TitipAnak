@php
    $catatan = $anak->catatanKesehatan;
    $kolom = [
        ['label' => 'Riwayat medis', 'nilai' => $catatan?->riwayat_medis, 'kosong' => 'Tidak ada riwayat medis tercatat.', 'warna' => 'bg-paper'],
        ['label' => 'Alergi', 'nilai' => $catatan?->alergi, 'kosong' => 'Tidak ada alergi tercatat.', 'warna' => 'bg-coral'],
        ['label' => 'Pantangan makanan', 'nilai' => $catatan?->pantangan_makanan, 'kosong' => 'Tidak ada pantangan makanan tercatat.', 'warna' => 'bg-yellow'],
        ['label' => 'Catatan lain', 'nilai' => $catatan?->catatan, 'kosong' => 'Tidak ada catatan tambahan.', 'warna' => 'bg-paper'],
    ];
@endphp

<div class="grid gap-6">
    <div class="grid gap-3">
        <a href="{{ route('pengasuh.catatan-kesehatan.index') }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
            Kembali ke Catatan Kesehatan
        </a>
        <div>
            <h1 class="text-4xl font-bold leading-tight">Catatan Kesehatan</h1>
            <p class="text-muted">{{ $anak->nama_lengkap }} · {{ $anak->kelompokUsia?->nama }}@if ($anak->usiaLabel()) · {{ $anak->usiaLabel() }}@endif</p>
        </div>
    </div>

    @if ($catatan === null)
        <div role="alert" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="⚠️" /></span>
            <p>Catatan kesehatan belum diisi.</p>
        </div>
    @elseif ($catatan->tanpaKondisiKhusus())
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="✅" /></span>
            <p>Tidak ada kondisi khusus yang dicatat.</p>
        </div>
    @endif

    @if ($catatan !== null)
        <section aria-labelledby="rincian-kesehatan" class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-5 sm:p-6">
            <h2 id="rincian-kesehatan" class="text-xl font-bold">Rincian catatan kesehatan</h2>
            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach ($kolom as $item)
                    <div class="grid content-start gap-2 rounded-ta border border-ink p-4 {{ filled($item['nilai']) ? $item['warna'] : 'border-dashed bg-cream' }}">
                        <dt class="text-sm font-bold">{{ $item['label'] }}</dt>
                        <dd class="whitespace-pre-line break-words text-sm">{{ filled($item['nilai']) ? $item['nilai'] : $item['kosong'] }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="border-t border-ink/20 pt-4 text-xs text-muted">
                Terakhir diperbarui {{ $catatan->updated_at->translatedFormat('d M Y, H:i') }}
            </p>
        </section>
    @endif
</div>
