{{-- PBI-20c: dashboard Orang Tua --}}
@php
    $statusInfo = [
        'belum' => ['Belum datang', 'bg-yellow'],
        'hadir' => ['Sedang di daycare', 'bg-mint'],
        'pulang' => ['Sudah dijemput', 'bg-blue'],
    ];
    $labelStatus = \App\Models\Pendaftaran::STATUS;
    $ringkasPendaftaran = collect($data['pendaftaranPerStatus'])->map(fn ($n, $s) => $n.' '.strtolower($labelStatus[$s] ?? $s))->implode(' · ');
    $perhatian = [];
    if ($data['tagihanTerlambat'] > 0) {
        $perhatian[] = ['⚠️', $data['tagihanTerlambat'].' tagihan sudah lewat jatuh tempo', 'bg-coral', route('orang-tua.tagihan.index')];
    }
    if (($data['pendaftaranPerStatus']['draft'] ?? 0) > 0) {
        $perhatian[] = ['📝', ($data['pendaftaranPerStatus']['draft']).' pendaftaran masih Draft. Lengkapi lalu ajukan.', 'bg-yellow', route('orang-tua.pendaftaran.index')];
    }
    if ($data['tagihanBelumLunas'] > 0 && $data['tagihanTerlambat'] === 0 && $data['jatuhTempoTerdekat']) {
        $perhatian[] = ['💳', 'Tagihan terdekat jatuh tempo '.$data['jatuhTempoTerdekat']->format('d/m/Y'), 'bg-cream', route('orang-tua.tagihan.index')];
    }
    foreach ($data['notifikasiPembayaran'] ?? [] as $np) {
        if ($np->status === 'terverifikasi') {
            $masa = $np->berlaku_sampai ? ' · aktif s.d. '.\Carbon\Carbon::parse($np->berlaku_sampai)->format('d/m/Y') : '';
            $perhatian[] = ['✅', 'Pembayaran '.$np->nomor_tagihan.' ('.$np->nama_paket.') telah diverifikasi (Lunas)'.$masa, 'bg-mint', route('orang-tua.tagihan.index')];
        } elseif ($np->status === 'ditolak') {
            $alasan = $np->catatan ? ': '.$np->catatan : '';
            $perhatian[] = ['⚠️', 'Bukti pembayaran '.$np->nomor_tagihan.' ditolak'.$alasan.'. Unggah ulang bukti baru.', 'bg-coral', route('orang-tua.tagihan.index')];
        }
    }
@endphp

@if ($l = $data['langkahBerikut'])
    {{-- Panduan langkah berikutnya untuk orang tua yang anaknya belum aktif --}}
    <section class="flex flex-wrap items-center gap-4 rounded-ta border-[1.5px] border-ink px-5 py-4 {{ $l['warna'] }}" aria-labelledby="judul-langkah">
        <span class="grid size-12 shrink-0 place-items-center rounded-full border-[1.5px] border-ink bg-paper text-2xl" aria-hidden="true"><x-ikon :e="$l['ikon']" /></span>
        <div class="min-w-0 flex-1">
            <h2 id="judul-langkah" class="text-lg font-bold">{{ $l['judul'] }}</h2>
            <p class="text-sm">{{ $l['teks'] }}</p>
        </div>
        <a href="{{ $l['tautan'] }}" class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-ink px-5 text-sm font-semibold text-paper transition hover:-translate-y-0.5">{{ $l['tombol'] }} →</a>
    </section>
@endif

@if ($insiden = $data['insidenBaru'])
    <section class="flex flex-wrap items-center justify-between gap-3 rounded-ta border-[1.5px] border-ink bg-coral/35 px-4 py-3">
        <div>
            <p class="font-bold">Kabar penting tentang {{ $insiden->anak->nama_lengkap }}</p>
            <p class="text-sm">{{ $insiden->judul }} · {{ $insiden->waktu_kejadian->format('d/m H:i') }}</p>
        </div>
        <button type="button" wire:click="bukaKabar({{ $insiden->id }})" class="inline-flex min-h-11 items-center rounded-ta border border-ink bg-paper px-3 text-sm font-semibold">Lihat kabar {{ $insiden->anak->nama_lengkap }}</button>
    </section>
@endif

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-dashboard.kartu warna="bg-blue" ikon="🧒" label="Anak saya" :nilai="$data['anak']->count()" ket="aktif di daycare" :href="route('orang-tua.kabar-hari-ini')" />
    <x-dashboard.kartu warna="bg-mint" ikon="🏠" label="Sedang di daycare" :nilai="$data['anak']->where('status', 'hadir')->count()" ket="anak yang sudah tiba" :href="route('orang-tua.kabar-hari-ini')" />
    <x-dashboard.kartu warna="bg-yellow" ikon="📝" label="Pendaftaran" :nilai="$data['jumlahPendaftaran']" :ket="$ringkasPendaftaran ?: 'belum ada pendaftaran'" :href="route('orang-tua.pendaftaran.index')" />
    <x-dashboard.kartu warna="bg-coral" ikon="💳" label="Tagihan belum lunas" :nilai="$data['tagihanBelumLunas']" :ket="$rupiah($data['nominalBelumLunas'])" :href="route('orang-tua.tagihan.index')" />
</div>

<div class="grid gap-6 lg:grid-cols-3 lg:items-start">
    {{-- Kabar anak hari ini --}}
    <section class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper lg:col-span-2" aria-labelledby="judul-kabar">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-ink bg-mint px-4 py-3">
            <h2 id="judul-kabar" class="text-lg font-bold">Kabar anak hari ini</h2>
            <a href="{{ route('orang-tua.kabar-hari-ini') }}" class="text-sm font-semibold underline">Lihat selengkapnya →</a>
        </header>
        @forelse ($data['anak'] as $d)
            @php $a = $d['anak']; $h = $d['kehadiran']; $kabar = $d['kabar']; @endphp
            <div class="flex flex-wrap items-center gap-3 border-t border-ink px-4 py-3 first:border-t-0" wire:key="anak-{{ $a->id }}">
                <span class="grid size-11 shrink-0 place-items-center rounded-full border-[1.5px] border-ink bg-paper text-lg font-bold" aria-hidden="true">{{ mb_strtoupper(mb_substr($a->nama_lengkap, 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <div class="font-bold">{{ $a->nama_lengkap }}</div>
                    @if ($kabar)
                        <button type="button" wire:click="bukaKabar({{ $kabar->id }})" class="text-left text-sm font-semibold underline">{{ $kabar->judul }}</button>
                        <p class="text-xs text-muted">Pukul {{ $kabar->waktu_kejadian->format('H:i') }} · Dicatat {{ $kabar->pengasuh?->nama ?? 'Pengasuh' }}</p>
                    @endif
                    <div class="text-sm text-muted">
                        @if (! $h)
                            Belum tiba di daycare
                        @else
                            Tiba {{ $h->check_in_pada->format('H:i') }}@if ($h->kondisi_check_in) · {{ $h->kondisi_check_in }}@endif
                            @if ($h->check_out_pada) · Dijemput {{ $h->check_out_pada->format('H:i') }}@endif
                        @endif
                    </div>
                </div>
                <span class="rounded-full border border-ink px-3 py-1 text-xs font-semibold {{ $statusInfo[$d['status']][1] }}">{{ $statusInfo[$d['status']][0] }}</span>
            </div>
        @empty
            <p class="px-4 py-8 text-center text-sm text-muted">Belum ada anak yang aktif. Kabar anak muncul setelah pendaftaran disetujui.</p>
        @endforelse
    </section>

    {{-- Perlu diperhatikan --}}
    <section class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper" aria-labelledby="judul-perhatian">
        <header class="border-b-[1.5px] border-ink bg-yellow px-4 py-3">
            <h2 id="judul-perhatian" class="text-lg font-bold">Perlu diperhatikan</h2>
        </header>
        @forelse ($perhatian as [$ikon, $teks, $warna, $tautan])
            <a href="{{ $tautan }}" class="flex items-center gap-3 border-t border-ink px-4 py-3 text-sm transition first:border-t-0 hover:bg-cream">
                <span class="grid size-9 shrink-0 place-items-center rounded-full border-[1.5px] border-ink {{ $warna }}" aria-hidden="true"><x-ikon :e="$ikon" /></span>
                <span>{{ $teks }}</span>
            </a>
        @empty
            <p class="flex items-center gap-2 px-4 py-6 text-sm"><x-ikon e="✅" /> Tidak ada yang perlu Anda urus saat ini.</p>
        @endforelse
    </section>
</div>

@if ($data['bolehLihatLaporan'] && $data['anak']->isNotEmpty())
    @php
        $tanggalLaporan = fn ($t) => $t->isToday() ? 'Hari ini' : ($t->isYesterday() ? 'Kemarin' : $t->translatedFormat('d M Y'));
        $durasiTidur = fn (?int $m) => $m === null ? null : trim((intdiv($m, 60) ? intdiv($m, 60).' j ' : '').($m % 60 ? ($m % 60).' m' : ''));
    @endphp
    <div class="grid gap-6 lg:grid-cols-5 lg:items-start">
        {{-- PK4-142: laporan harian terbaru per anak --}}
        <section class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper lg:col-span-2" aria-labelledby="judul-laporan">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-ink bg-blue px-4 py-3">
                <h2 id="judul-laporan" class="text-lg font-bold">Laporan terbaru</h2>
                <a href="{{ route('orang-tua.laporan-anak.index') }}" class="text-sm font-semibold underline">Semua laporan →</a>
            </header>
            @foreach ($data['laporanTerbaru'] as ['anak' => $a, 'laporan' => $l])
                @if ($l)
                    <a href="{{ route('orang-tua.laporan-anak.index', ['anakId' => $a->id, 'tanggal' => $l->tanggal->toDateString()]) }}"
                        class="block border-t border-ink px-4 py-3 text-sm transition first:border-t-0 hover:bg-cream" wire:key="laporan-{{ $a->id }}">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2">
                            <b>{{ $a->nama_lengkap }}</b>
                            <span class="text-xs text-muted">{{ $tanggalLaporan($l->tanggal) }}@if ($l->pengasuh) · {{ $l->pengasuh->nama }}@endif</span>
                        </div>
                        <div class="mt-1 flex flex-wrap gap-1.5 text-xs">
                            @if ($l->suasana_hati)<span class="rounded-full border border-ink bg-yellow px-2 py-0.5">Suasana hati: {{ $l->labelSuasanaHati() }}</span>@endif
                            @if ($l->status_makan)<span class="rounded-full border border-ink bg-mint px-2 py-0.5">Makan: {{ $l->labelStatusMakan() }}</span>@endif
                            @if ($l->durasi_tidur_menit)<span class="rounded-full border border-ink bg-blue px-2 py-0.5">Tidur: {{ $durasiTidur($l->durasi_tidur_menit) }}</span>@endif
                            @if ($l->lampiran_count)<span class="rounded-full border border-ink bg-cream px-2 py-0.5">{{ $l->lampiran_count }} foto</span>@endif
                        </div>
                        @if ($l->catatan_aktivitas)
                            <p class="mt-1.5 line-clamp-2 text-muted">{{ $l->catatan_aktivitas }}</p>
                        @endif
                    </a>
                @else
                    <div class="border-t border-ink px-4 py-3 text-sm first:border-t-0" wire:key="laporan-{{ $a->id }}">
                        <b>{{ $a->nama_lengkap }}</b>
                        <p class="text-muted">Belum ada laporan harian dari pengasuh.</p>
                    </div>
                @endif
            @endforeach
        </section>

        {{-- PK4-142: foto kegiatan terbaru --}}
        <section class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper lg:col-span-3" aria-labelledby="judul-foto">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-ink bg-coral px-4 py-3">
                <h2 id="judul-foto" class="text-lg font-bold">Foto kegiatan terbaru</h2>
                <a href="{{ route('orang-tua.laporan-anak.index') }}" class="text-sm font-semibold underline">Lihat di laporan →</a>
            </header>
            @if ($data['fotoTerbaru']->isEmpty())
                <p class="px-4 py-8 text-center text-sm text-muted">Belum ada foto kegiatan. Foto muncul setelah pengasuh melampirkannya di laporan harian.</p>
            @else
                <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3">
                    @foreach ($data['fotoTerbaru'] as $f)
                        <a href="{{ route('orang-tua.laporan-anak.index', ['anakId' => $f->anak_id, 'tanggal' => $f->tanggal_laporan->toDateString()]) }}"
                            class="group overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper" wire:key="foto-{{ $f->id }}">
                            <img src="{{ $f->url() }}" alt="{{ $f->keterangan ?: 'Foto kegiatan '.$f->nama_anak }}" loading="lazy"
                                class="aspect-[4/3] w-full object-cover transition duration-200 group-hover:scale-[1.02]">
                            <span class="block border-t-[1.5px] border-ink bg-cream px-2.5 py-1.5 text-xs">
                                <b>{{ $f->nama_anak }}</b> · {{ $tanggalLaporan($f->tanggal_laporan) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-2 lg:items-start">
    <x-dashboard.menu-makan :menu="$data['menuMakan']" />
    <x-dashboard.pengumuman :pengumuman="$data['pengumuman']" :semua="route('orang-tua.pengumuman.index')" />
</div>
