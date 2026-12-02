@php
    // Alert per status anak, mengikuti komponen "Banner & alert" di docs/frontend-guideline.html.
    $alert = [
        'aktif' => ['bg-mint', '✅', 'Aktif.', 'Anak ini aktif mengikuti layanan daycare.'],
        'menunggu' => ['bg-yellow', '⏳', 'Menunggu.', 'Status anak akan aktif setelah pendaftaran disetujui dan kelompok usia ditetapkan.'],
        'nonaktif' => ['bg-coral', '⚠️', 'Nonaktif.', 'Data anak ini sedang berstatus nonaktif.'],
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
        <a href="{{ route('admin.anak.index') }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline">
            ← Kembali ke Data Anak
        </a>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold leading-tight">{{ $anak->nama_lengkap }}</h1>
                <p class="text-muted">
                    {{ $anak->labelJenisKelamin() }}@if ($usia) · Usia {{ $usia }}@endif
                    · Orang tua: {{ $anak->orangTua?->nama ?? '—' }}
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

    @if (session('galat'))
        <div role="alert" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-coral px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="⚠️" /></span>
            <span><b>Perhatian.</b> {{ session('galat') }}</span>
        </div>
    @endif

    @if ($alert)
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink px-4 py-3 text-sm {{ $alert[0] }}">
            <span aria-hidden="true"><x-ikon :e="$alert[1]" /></span>
            <div class="grid gap-1">
                <span><b>{{ $alert[2] }}</b> {{ $alert[3] }}</span>
                @if ($anak->status === 'aktif' && $anak->kelompokUsia)
                    <span>Terdaftar di kelompok usia <b>{{ $anak->kelompokUsia->nama }}</b>.</span>
                @endif
            </div>
        </div>
    @endif

    <section aria-labelledby="identitas-heading" class="{{ $kartu }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="identitas-heading" class="text-xl font-bold">Identitas anak</h2>
            <a href="{{ route('admin.anak.ubah', $anak) }}"
                class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                Ubah data anak
            </a>
        </div>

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

    <div class="grid gap-6 lg:grid-cols-2">
        <section aria-labelledby="orang-tua-heading" class="{{ $kartu }}">
            <h2 id="orang-tua-heading" class="text-xl font-bold">Orang tua</h2>
            <dl class="grid items-start gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div class="grid gap-0.5">
                    <dt class="text-muted">Nama</dt>
                    <dd class="font-semibold">{{ $isi($anak->orangTua?->nama) }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">No. HP</dt>
                    <dd class="font-semibold">{{ $isi($profilOrangTua?->no_hp) }}</dd>
                </div>
                <div class="grid gap-0.5 sm:col-span-2">
                    <dt class="text-muted">Email</dt>
                    <dd class="break-words font-semibold">{{ $isi($anak->orangTua?->email) }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Pekerjaan</dt>
                    <dd class="font-semibold">{{ $isi($profilOrangTua?->pekerjaan) }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Kontak darurat</dt>
                    <dd class="font-semibold">{{ $isi($profilOrangTua?->kontak_darurat) }}</dd>
                </div>
                <div class="grid gap-0.5 sm:col-span-2">
                    <dt class="text-muted">Alamat</dt>
                    <dd class="font-semibold">{{ $isi($profilOrangTua?->alamat) }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="pendaftaran-heading" class="{{ $kartu }}">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="pendaftaran-heading" class="text-xl font-bold">Pendaftaran</h2>
                @if ($bisaPeriksaPendaftaran)
                    <a href="{{ route('admin.pendaftaran.detail', $anak->pendaftaran) }}"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                        Periksa pendaftaran
                    </a>
                @endif
            </div>

            @if ($anak->pendaftaran)
                <dl class="grid items-start gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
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
            @else
                <p class="{{ $kosong }}">Data pendaftaran tidak tersedia.</p>
            @endif
        </section>
    </div>

    <section aria-labelledby="kesehatan-heading" class="{{ $kartu }}">
        <h2 id="kesehatan-heading" class="text-xl font-bold">Catatan kesehatan</h2>

        @if ($catatanKesehatan)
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
        @else
            <p class="{{ $kosong }}">Catatan kesehatan belum diisi.</p>
        @endif
    </section>

    <section aria-labelledby="penjemput-heading" class="{{ $kartu }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="penjemput-heading" class="text-xl font-bold">Penjemput terdaftar</h2>
            <span class="inline-flex rounded-full border border-ink bg-paper px-3 py-1 text-xs font-semibold">{{ $penjemput->count() }} orang</span>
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

    @if ($bisaDihapus)
        {{-- PBI-12e: Admin boleh menghapus data anak yang salah input atau tidak jadi mendaftar. --}}
        <section aria-labelledby="hapus-anak-heading"
            class="grid gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-6 sm:flex sm:items-center sm:justify-between">
            <div class="grid gap-0.5">
                <h2 id="hapus-anak-heading" class="text-xl font-bold">Hapus data anak?</h2>
                <p class="text-sm text-muted">
                    Hapus data anak jika salah input atau tidak jadi mendaftar. Pendaftaran terkait juga akan dihapus dari daftar.
                </p>
            </div>
            <button type="button" wire:click="konfirmasiHapus"
                class="inline-flex min-h-11 w-fit shrink-0 items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-coral px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                Hapus data anak
            </button>
        </section>
    @endif

    @if ($konfirmasiHapusTerbuka && $bisaDihapus)
        <x-konfirmasi-hapus judul="Hapus data anak?" tombol="Ya, hapus">
            <x-anak.pesan-hapus :anak="$anak" />
        </x-konfirmasi-hapus>
    @endif
</div>
