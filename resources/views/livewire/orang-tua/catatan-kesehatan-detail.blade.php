@php
    $usia = $anak->usiaLabel();
    $catatanKesehatan = $anak->catatanKesehatan;
    $tanggal = fn ($waktu) => $waktu?->translatedFormat('d M Y, H:i') ?? '—';
    $kartu = 'grid content-start gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-6';

    $kolomKesehatan = [
        [
            'kunci' => 'riwayat_medis',
            'label' => 'Riwayat medis',
            'nilai' => $catatanKesehatan?->riwayat_medis,
            'kosong' => 'Tidak ada riwayat medis khusus.',
            'sorotan' => null,
        ],
        [
            'kunci' => 'alergi',
            'label' => 'Alergi',
            'nilai' => $catatanKesehatan?->alergi,
            'kosong' => 'Tidak ada alergi tercatat.',
            'sorotan' => ['bg-coral', 'Perlu diperhatikan'],
        ],
        [
            'kunci' => 'pantangan_makanan',
            'label' => 'Pantangan makanan',
            'nilai' => $catatanKesehatan?->pantangan_makanan,
            'kosong' => 'Tidak ada pantangan makanan tercatat.',
            'sorotan' => ['bg-yellow', 'Perlu diperhatikan'],
        ],
        [
            'kunci' => 'catatan',
            'label' => 'Catatan lain',
            'nilai' => $catatanKesehatan?->catatan,
            'kosong' => 'Tidak ada catatan tambahan.',
            'sorotan' => null,
        ],
    ];
@endphp

<div class="grid gap-6">
    <div class="grid gap-3">
        <a href="{{ $kembaliUrl }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline">
            ← {{ $kembaliLabel }}
        </a>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold leading-tight">Catatan Kesehatan</h1>
                <p class="text-muted">
                    {{ $anak->nama_lengkap }} · {{ $anak->labelJenisKelamin() }}@if ($usia) · Usia {{ $usia }}@endif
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

    @if ($catatanKesehatan !== null && $catatanKesehatan->tanpaKondisiKhusus())
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="✅" /></span>
            <span>
                <b>Tidak ada kondisi khusus.</b> Anda mengonfirmasi bahwa {{ $anak->nama_lengkap }} tidak memiliki riwayat medis, alergi, maupun pantangan makanan khusus.
            </span>
        </div>
    @elseif ($catatanKesehatan !== null)
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="✅" /></span>
            <span>
                <b>Catatan kesehatan tersimpan.</b> Informasi ini digunakan pengasuh untuk merawat {{ $anak->nama_lengkap }} dengan aman.
            </span>
        </div>
    @else
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="⏳" /></span>
            <span>
                <b>Belum diisi.</b> Catatan kesehatan {{ $anak->nama_lengkap }} belum dilengkapi.
                @if ($pendaftaranDraft)
                    Lengkapi catatan ini sebagai syarat kelengkapan pendaftaran Draft.
                @endif
            </span>
        </div>
    @endif

    <section aria-labelledby="anak-heading" class="{{ $kartu }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="anak-heading" class="text-xl font-bold">Informasi anak</h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('orang-tua.anak.detail', $anak) }}"
                    class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                    Lihat detail anak
                </a>
                @if ($anak->pendaftaran && auth()->user()?->can('kelola pendaftaran sendiri'))
                    <a href="{{ route('orang-tua.pendaftaran.detail', $anak->pendaftaran) }}"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                        Lihat status pendaftaran
                    </a>
                @endif
            </div>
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
            <div class="grid gap-0.5">
                <dt class="text-muted">Status pendaftaran</dt>
                <dd>
                    @if ($anak->pendaftaran)
                        <x-pendaftaran.status-badge :status="$anak->pendaftaran->status" />
                    @else
                        <span class="font-semibold">—</span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    <section aria-labelledby="rincian-kesehatan-heading" class="{{ $kartu }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <h2 id="rincian-kesehatan-heading" class="text-xl font-bold">Rincian catatan kesehatan</h2>
                <span @class([
                    'inline-flex w-fit items-center whitespace-nowrap rounded-full border border-ink px-3 py-1 text-xs font-semibold',
                    'bg-mint' => $catatanKesehatan !== null,
                    'bg-yellow' => $catatanKesehatan === null,
                ])>
                    {{ $catatanKesehatan !== null ? 'Sudah diisi' : 'Belum diisi' }}
                </span>
            </div>

            @if ($catatanKesehatan !== null)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('orang-tua.catatan-kesehatan.ubah', $anak) }}"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                        Ubah catatan kesehatan
                    </a>
                    <button type="button" wire:click="konfirmasiHapus"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-coral px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                        Hapus catatan kesehatan
                    </button>
                </div>
            @else
                <a href="{{ route('orang-tua.catatan-kesehatan.buat', ['anak' => $anak, 'dari' => 'catatan-kesehatan-detail']) }}"
                    class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                    Isi catatan kesehatan
                </a>
            @endif
        </div>

        @if ($catatanKesehatan !== null)
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($kolomKesehatan as $kolom)
                    @php
                        $terisi = filled($kolom['nilai']);
                    @endphp
                    <div wire:key="kolom-{{ $kolom['kunci'] }}" @class([
                        'grid content-start gap-2 rounded-ta border border-ink p-4',
                        'bg-paper' => $terisi,
                        'border-dashed bg-cream' => ! $terisi,
                    ])>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold">{{ $kolom['label'] }}</h3>
                            @if ($terisi && $kolom['sorotan'])
                                <span class="inline-flex w-fit items-center whitespace-nowrap rounded-full border border-ink px-2.5 py-0.5 text-xs font-semibold {{ $kolom['sorotan'][0] }}">
                                    {{ $kolom['sorotan'][1] }}
                                </span>
                            @endif
                        </div>

                        @if ($terisi)
                            <p class="whitespace-pre-line text-sm">{{ $kolom['nilai'] }}</p>
                        @else
                            <p class="text-sm text-muted">{{ $kolom['kosong'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <dl class="flex flex-wrap gap-x-6 gap-y-2 border-t border-ink/20 pt-4 text-xs text-muted">
                <div class="flex gap-1.5">
                    <dt>Dicatat pada:</dt>
                    <dd class="font-semibold text-ink">{{ $tanggal($catatanKesehatan->created_at) }}</dd>
                </div>
                <div class="flex gap-1.5">
                    <dt>Terakhir diperbarui:</dt>
                    <dd class="font-semibold text-ink">{{ $tanggal($catatanKesehatan->updated_at) }}</dd>
                </div>
            </dl>
        @else
            <div class="grid justify-items-center gap-2 rounded-ta border-[1.5px] border-dashed border-ink bg-cream p-8 text-center">
                <span class="grid size-14 place-items-center rounded-full border-[1.5px] border-ink bg-paper" aria-hidden="true">
                    <x-ikon e="📋" class="size-7" />
                </span>
                <p class="font-semibold">Catatan kesehatan belum diisi.</p>
                <p class="max-w-md text-sm text-muted">
                    Isi riwayat medis, alergi, pantangan makanan, atau catatan perawatan khusus agar pengasuh mengetahui kebutuhan {{ $anak->nama_lengkap }}.
                </p>
                <a href="{{ route('orang-tua.catatan-kesehatan.buat', ['anak' => $anak, 'dari' => 'catatan-kesehatan-detail']) }}"
                    class="mt-2 inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5">
                    Isi catatan kesehatan
                </a>
            </div>
        @endif
    </section>

    @if ($konfirmasiHapusTerbuka && $catatanKesehatan !== null)
        <x-konfirmasi-hapus judul="Hapus catatan kesehatan?" tombol="Ya, hapus">
            <p>Catatan kesehatan {{ $anak->nama_lengkap }} akan dihapus. Anda dapat mengisinya kembali setelah penghapusan.</p>
            @if ($anak->pendaftaran?->status === 'menunggu_verifikasi')
                <p class="mt-2">Pendaftaran akan kembali ke Draft sampai catatan kesehatan diisi lagi.</p>
            @endif
        </x-konfirmasi-hapus>
    @endif
</div>
