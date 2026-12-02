@php
    $statusInfo = [
        'belum' => ['Belum datang', 'bg-yellow'],
        'hadir' => ['Sedang di daycare', 'bg-mint'],
        'pulang' => ['Sudah dijemput', 'bg-blue'],
    ];
@endphp

<div class="grid gap-6" wire:poll.60s>
    <header>
        <h1 class="text-4xl font-bold leading-tight">Kabar Hari Ini</h1>
        <p class="text-muted">{{ $hariList[$hariIni->dayOfWeekIso] }}, {{ $hariIni->day }}/{{ $hariIni->month }}/{{ $hariIni->year }}</p>
    </header>

    @if ($detailKabar)
        <section class="grid gap-3" aria-labelledby="judul-detail-kabar">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="judul-detail-kabar" class="text-xl font-bold">Kabar {{ $detailKabar->anak->nama_lengkap }} dari Pengasuh</h2>
                <a href="{{ route('orang-tua.kabar-hari-ini') }}" class="text-sm font-semibold underline">Tutup detail</a>
            </div>
            <x-kabar-anak :kabar="$riwayatInsiden->last() ?? $detailKabar" />
            @if ($riwayatInsiden->count() > 1)
                <details class="rounded-ta border border-ink bg-paper p-3" wire:ignore.self wire:key="riwayat-insiden-{{ $detailKabar->laporan_insiden_id }}">
                    <summary class="cursor-pointer text-sm font-semibold">Lihat riwayat insiden</summary>
                    <ol class="mt-3 grid gap-2">
                        @foreach ($riwayatInsiden->slice(0, -1) as $sebelumnya)
                            <li wire:key="riwayat-kabar-{{ $sebelumnya->id }}"><x-kabar-anak :kabar="$sebelumnya" /></li>
                        @endforeach
                    </ol>
                </details>
            @endif
        </section>
    @endif

    @forelse ($kabar as $k)
        @php
            $a = $k['anak'];
            $h = $k['kehadiran'];
            $status = $k['status'];
        @endphp
        <section wire:key="kabar-{{ $a->id }}" class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper" aria-labelledby="kabar-judul-{{ $a->id }}">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b-[1.5px] border-ink px-4 py-3 {{ $statusInfo[$status][1] }}">
                <div>
                    <h2 id="kabar-judul-{{ $a->id }}" class="text-lg font-bold">Kabar {{ $a->nama_lengkap }} hari ini</h2>
                    @if ($a->kelompokUsia)
                        <p class="text-xs">Kelompok {{ $a->kelompokUsia->nama }}</p>
                    @endif
                </div>
                <span class="rounded-full border border-ink bg-paper px-3 py-1 text-xs font-semibold">{{ $statusInfo[$status][0] }}</span>
            </header>

            <div class="grid gap-3 p-4">
                <h3 class="text-sm font-bold">Linimasa hari ini</h3>
                <ol class="grid gap-2">
                    @forelse ($k['linimasa'] as $kejadian)
                        @if ($kejadian['jenis'] === 'kabar')
                            <li wire:key="kabar-pengasuh-{{ $kejadian['kabar']->id }}">
                                <x-kabar-anak :kabar="$kejadian['kabar']" />
                                @if ($kejadian['kabar']->laporan_insiden_id)
                                    <button type="button" wire:click="bukaKabar({{ $kejadian['kabar']->id }})" class="min-h-11 px-3 text-sm font-semibold underline">Buka detail insiden</button>
                                @endif
                            </li>
                        @else
                            @php($pulang = $kejadian['jenis'] === 'pulang')
                            <li wire:key="presensi-{{ $a->id }}-{{ $kejadian['jenis'] }}" class="flex items-center justify-between gap-3 rounded-ta border border-ink px-3 py-2.5 {{ $pulang ? 'bg-blue' : 'bg-mint' }}">
                                <div>
                                    <p class="font-bold">{{ $pulang ? 'Dijemput' : 'Tiba di daycare' }}</p>
                                    <p class="text-sm">
                                        @if ($pulang)
                                            {{ $h->nama_penjemput ? 'Oleh '.$h->nama_penjemput : 'Penjemput tercatat' }}
                                        @elseif ($h->kondisi_check_in)
                                            <x-ikon :e="$ikonKondisi[$h->kondisi_check_in] ?? '🙂'" /> {{ $h->kondisi_check_in }}
                                        @else
                                            Kondisi belum dicatat
                                        @endif
                                    </p>
                                </div>
                                <time datetime="{{ $kejadian['waktu']->toIso8601String() }}" class="rounded-full border border-ink bg-paper px-3 py-1 text-sm font-semibold">{{ $kejadian['waktu']->format('H:i') }}</time>
                            </li>
                        @endif
                    @empty
                        <li class="rounded-ta border border-dashed border-ink px-3 py-2.5 text-sm text-muted">
                            {{ $h ? 'Kabar Pengasuh tampil di bagian detail.' : 'Belum tiba' }}
                        </li>
                    @endforelse
                </ol>
                @if ($status === 'hadir')<p class="text-sm text-muted">Belum dijemput</p>@endif
            </div>

            @if ($status === 'hadir')
                <section class="grid gap-2 border-t border-ink p-4" aria-label="Rencana kegiatan hari ini">
                    <h3 class="text-sm font-bold">Rencana kegiatan hari ini</h3>
                    @foreach (['berlangsung' => 'Sedang berlangsung menurut jadwal', 'berikutnya' => 'Berikutnya'] as $jenis => $label)
                        @if ($g = $k[$jenis])
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-ta border border-ink bg-cream px-3 py-2.5 text-sm">
                                <div>
                                    <p class="font-semibold">{{ $g->nama_kegiatan }}</p>
                                    <p class="text-xs text-muted">{{ $label }}</p>
                                    @if ($g->catatan)<p class="mt-1">{{ $g->catatan }}</p>@endif
                                </div>
                                <span class="whitespace-nowrap">{{ substr($g->jam_mulai, 0, 5) }} – {{ substr($g->jam_selesai, 0, 5) }}</span>
                            </div>
                        @endif
                    @endforeach
                    @if (! $k['berlangsung'] && ! $k['berikutnya'])
                        <p class="text-sm text-muted">{{ $k['adaJadwal'] ? 'Semua kegiatan hari ini sudah selesai.' : 'Belum ada jadwal kegiatan untuk kelompok ini hari ini.' }}</p>
                    @endif
                </section>
            @endif

            <footer class="border-t border-ink bg-cream px-4 py-2.5 text-sm">
                <a href="{{ route('orang-tua.jadwal-anak') }}" class="font-semibold underline">Lihat jadwal lengkap dan pengasuh →</a>
            </footer>
        </section>
    @empty
        <p class="rounded-ta border-[1.5px] border-ink bg-cream p-5">Belum ada anak yang aktif. Kabar akan muncul setelah pendaftaran anak disetujui.</p>
    @endforelse

    @if ($kabar->isNotEmpty())
        <x-dashboard.menu-makan :menu="$menuMakan" />
    @endif
</div>
