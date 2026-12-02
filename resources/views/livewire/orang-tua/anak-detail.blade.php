@php
    // Alert per status anak, mengikuti komponen "Banner & alert" di docs/frontend-guideline.html.
    $alert = [
        'aktif' => ['bg-mint', '✅', 'Aktif.', 'Data anak aktif mengikuti layanan daycare.'],
        'menunggu' => ['bg-yellow', '⏳', 'Menunggu.', 'Status anak akan aktif setelah pendaftaran disetujui dan kelompok usia ditetapkan oleh Admin.'],
        'nonaktif' => ['bg-coral', '⚠️', 'Nonaktif.', 'Data anak saat ini berstatus nonaktif.'],
    ][$anak->status] ?? null;

    $usia = $anak->usiaLabel();
    $tanggal = fn ($waktu) => $waktu?->translatedFormat('d M Y, H:i') ?? '—';
    $isi = fn ($nilai) => filled($nilai) ? $nilai : '—';
    $kartu = 'grid content-start gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-6';
    $kosong = 'rounded-ta border-[1.5px] border-dashed border-ink bg-cream px-4 py-6 text-center text-sm text-muted';
    $catatanKesehatan = $anak->catatanKesehatan;
    $penjemput = $anak->penjemputTerdaftar;
@endphp

<div class="grid gap-6">
    <div class="grid gap-3">
        <a href="{{ route('orang-tua.anak.index') }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline">
            ← Kembali ke Data Anak
        </a>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold leading-tight">{{ $anak->nama_lengkap }}</h1>
                <p class="text-muted">
                    {{ $anak->labelJenisKelamin() }}@if ($usia) · Usia {{ $usia }}@endif
                </p>
            </div>
            <x-anak.status-badge :status="$anak->status" class="text-sm" />
        </div>
    </div>

    @if (session('sukses'))
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="✅" /></span>
            <span><b>Berhasil.</b> {{ session('sukses') }}</span>
        </div>
    @endif

    @if ($alert)
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink px-4 py-3 text-sm {{ $alert[0] }}">
            <x-ikon :e="$alert[1]" />
            <div class="grid gap-1">
                <span><b>{{ $alert[2] }}</b> {{ $alert[3] }}</span>
                @if ($anak->status === 'aktif' && $anak->kelompokUsia)
                    <span>Terdaftar di kelompok usia <b>{{ $anak->kelompokUsia->nama }}</b>.</span>
                @endif
            </div>
        </div>
    @endif

    <section aria-labelledby="identitas-heading" class="{{ $kartu }}">
        <h2 id="identitas-heading" class="text-xl font-bold">Identitas anak</h2>

        <dl class="grid items-start gap-x-6 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div class="grid gap-0.5">
                <dt class="text-muted">Nama lengkap</dt>
                <dd class="font-semibold">{{ $anak->nama_lengkap }}</dd>
            </div>
            <div class="grid gap-0.5">
                <dt class="text-muted">Tanggal lahir</dt>
                <dd class="font-semibold">
                    {{ $anak->tanggal_lahir?->translatedFormat('d M Y') ?? '—' }}
                    @if ($usia) <span class="font-normal text-muted">({{ $usia }})</span> @endif
                </dd>
            </div>
            <div class="grid gap-0.5">
                <dt class="text-muted">Jenis kelamin</dt>
                <dd class="font-semibold">{{ $anak->labelJenisKelamin() }}</dd>
            </div>
            <div class="grid gap-0.5">
                <dt class="text-muted">Kelompok usia</dt>
                <dd class="font-semibold">
                    @if ($anak->kelompokUsia)
                        {{ $anak->kelompokUsia->nama }}
                        <span class="font-normal text-muted">({{ $anak->kelompokUsia->usia_min_bulan }}–{{ $anak->kelompokUsia->usia_maks_bulan }} bulan)</span>
                    @else
                        Belum ditetapkan
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    @if ($anak->pendaftaran)
        <section aria-labelledby="pendaftaran-heading" class="{{ $kartu }}">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="pendaftaran-heading" class="text-xl font-bold">Pendaftaran</h2>
                @if (auth()->user()?->can('kelola pendaftaran sendiri'))
                    <a href="{{ route('orang-tua.pendaftaran.detail', $anak->pendaftaran) }}"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                        Lihat status pendaftaran
                    </a>
                @endif
            </div>

            <dl class="grid items-start gap-x-6 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div class="grid gap-0.5">
                    <dt class="text-muted">Paket layanan</dt>
                    <dd class="font-semibold">
                        @if ($anak->pendaftaran->paketLayanan)
                            {{ $anak->pendaftaran->paketLayanan->nama }} · Rp {{ number_format($anak->pendaftaran->paketLayanan->harga, 0, ',', '.') }}
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Status pendaftaran</dt>
                    <dd><x-pendaftaran.status-badge :status="$anak->pendaftaran->status" /></dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Diajukan</dt>
                    <dd class="font-semibold">{{ $tanggal($anak->pendaftaran->diajukan_pada) }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Diverifikasi</dt>
                    <dd class="font-semibold">{{ $tanggal($anak->pendaftaran->diverifikasi_pada) }}</dd>
                </div>
            </dl>
        </section>
    @endif

    <section aria-labelledby="kesehatan-heading" class="{{ $kartu }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="kesehatan-heading" class="text-xl font-bold">Catatan kesehatan</h2>
            @if (! $catatanKesehatan && auth()->user()?->can('kelola data anak'))
                <a href="{{ route('orang-tua.catatan-kesehatan.buat', $anak) }}"
                    class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                    Isi catatan kesehatan
                </a>
            @elseif ($catatanKesehatan && auth()->user()?->can('kelola data anak'))
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('orang-tua.catatan-kesehatan.detail', ['anak' => $anak, 'dari' => 'anak']) }}"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                        Lihat catatan kesehatan
                    </a>
                    <a href="{{ route('orang-tua.catatan-kesehatan.ubah', ['anak' => $anak, 'dari' => 'anak']) }}"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                        Ubah catatan kesehatan
                    </a>
                </div>
            @endif
        </div>

        @if ($catatanKesehatan)
            @if ($catatanKesehatan->tanpaKondisiKhusus())
                <p class="rounded-ta border border-ink bg-cream px-4 py-3 text-sm">
                    Tidak ada riwayat medis, alergi, maupun pantangan makanan khusus.
                </p>
            @else
                <dl class="grid items-start gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div class="grid gap-0.5">
                        <dt class="text-muted">Riwayat medis</dt>
                        <dd class="whitespace-pre-line font-semibold">{{ $isi($catatanKesehatan->riwayat_medis) }}</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted">Alergi</dt>
                        <dd class="whitespace-pre-line font-semibold">{{ $isi($catatanKesehatan->alergi) }}</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted">Pantangan makanan</dt>
                        <dd class="whitespace-pre-line font-semibold">{{ $isi($catatanKesehatan->pantangan_makanan) }}</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted">Catatan lain</dt>
                        <dd class="whitespace-pre-line font-semibold">{{ $isi($catatanKesehatan->catatan) }}</dd>
                    </div>
                </dl>
            @endif
        @else
            <p class="{{ $kosong }}">Catatan kesehatan belum diisi.</p>
        @endif
    </section>

    <section aria-labelledby="penjemput-heading" class="{{ $kartu }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <h2 id="penjemput-heading" class="text-xl font-bold">Penjemput terdaftar</h2>
                <span class="inline-flex rounded-full border border-ink bg-paper px-3 py-1 text-xs font-semibold">{{ $penjemput->count() }} orang</span>
            </div>
            @if (auth()->user()?->can('kelola penjemput'))
                <a href="{{ route('orang-tua.penjemput.index') }}"
                    class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                    Kelola penjemput
                </a>
            @endif
        </div>

        @if ($penjemput->isNotEmpty())
            <div class="relative overflow-x-auto rounded-ta border-[1.5px] border-ink">
                <table class="w-full border-collapse text-sm">
                    <caption class="sr-only">Daftar penjemput terdaftar untuk {{ $anak->nama_lengkap }}</caption>
                    <thead>
                        <tr class="bg-cream text-left">
                            <th scope="col" class="border-b-[1.5px] border-ink px-4 py-3 font-bold">Nama</th>
                            <th scope="col" class="border-b-[1.5px] border-ink px-4 py-3 font-bold">Hubungan</th>
                            <th scope="col" class="border-b-[1.5px] border-ink px-4 py-3 font-bold">No. HP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penjemput as $orang)
                            <tr wire:key="penjemput-{{ $orang->id }}" class="border-b border-ink last:border-b-0">
                                <td class="px-4 py-3 font-semibold">{{ $orang->nama_lengkap }}</td>
                                <td class="px-4 py-3">{{ $orang->hubungan }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $orang->no_hp }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="{{ $kosong }}">Belum ada penjemput terdaftar.</p>
        @endif
    </section>
</div>
