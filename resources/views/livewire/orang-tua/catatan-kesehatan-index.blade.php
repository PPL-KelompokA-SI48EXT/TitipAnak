@php
    $tanggal = fn ($waktu) => $waktu?->translatedFormat('d M Y, H:i') ?? '—';
    $isi = fn ($nilai) => filled($nilai) ? $nilai : '—';
@endphp

<div class="grid gap-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Catatan Kesehatan</h1>
            <p class="text-muted">Lihat riwayat medis, alergi, pantangan makanan, dan catatan perawatan anak Anda.</p>
        </div>
        <a href="{{ route('orang-tua.anak.index') }}"
            class="inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-2.5 text-sm font-semibold transition hover:bg-cream">
            Lihat data anak
        </a>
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

    @if ($anakBelumDiisi->isNotEmpty())
        <div role="note" class="flex flex-wrap items-center justify-between gap-3 rounded-ta border-[1.5px] border-ink bg-blue px-4 py-3 text-sm">
            <div class="flex items-start gap-3">
                <span aria-hidden="true"><x-ikon e="ℹ️" /></span>
                <span>
                    <b>Ada {{ $anakBelumDiisi->count() }} anak yang belum memiliki catatan kesehatan.</b>
                    Lengkapi catatan kesehatan agar pengasuh dapat merawat anak dengan aman.
                </span>
            </div>
            @if ($anakBelumDiisi->count() === 1)
                <a href="{{ route('orang-tua.catatan-kesehatan.buat', ['anak' => $anakBelumDiisi->first(), 'dari' => 'catatan-kesehatan']) }}"
                    class="inline-flex min-h-11 items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                    Isi catatan kesehatan
                </a>
            @endif
        </div>
    @endif

    @forelse ($anak as $a)
        @php
            $usia = $a->usiaLabel();
            $catatan = $a->catatanKesehatan;
        @endphp
        <article wire:key="catatan-anak-{{ $a->id }}"
            class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="grid gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold">{{ $a->nama_lengkap }}</h2>
                        <x-anak.status-badge :status="$a->status" />
                        <span @class([
                            'inline-flex w-fit items-center whitespace-nowrap rounded-full border border-ink px-3 py-1 text-xs font-semibold',
                            'bg-mint' => $catatan !== null,
                            'bg-yellow' => $catatan === null,
                        ])>
                            {{ $catatan !== null ? 'Sudah diisi' : 'Belum diisi' }}
                        </span>
                    </div>
                    <p class="text-sm text-muted">
                        {{ $a->labelJenisKelamin() }}@if ($usia) · Usia {{ $usia }}@endif
                        · {{ $a->kelompokUsia?->nama ?? 'Kelompok usia belum ditetapkan' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($catatan !== null)
                        <a href="{{ route('orang-tua.catatan-kesehatan.detail', $a) }}"
                            class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream"
                            aria-label="Lihat catatan kesehatan {{ $a->nama_lengkap }}">
                            Lihat rincian
                        </a>
                        <a href="{{ route('orang-tua.catatan-kesehatan.ubah', ['anak' => $a, 'dari' => 'catatan-kesehatan']) }}"
                            class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5"
                            aria-label="Ubah catatan kesehatan {{ $a->nama_lengkap }}">
                            Ubah catatan
                        </a>
                        <button type="button" wire:click="konfirmasiHapus({{ $a->id }})"
                            class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-coral px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5"
                            aria-label="Hapus catatan kesehatan {{ $a->nama_lengkap }}">
                            Hapus catatan
                        </button>
                    @else
                        <a href="{{ route('orang-tua.catatan-kesehatan.buat', ['anak' => $a, 'dari' => 'catatan-kesehatan']) }}"
                            class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5"
                            aria-label="Isi catatan kesehatan {{ $a->nama_lengkap }}">
                            Isi catatan kesehatan
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid gap-3 border-t border-ink/20 pt-4">
                @if ($catatan !== null)
                    @if ($catatan->tanpaKondisiKhusus())
                        <p class="rounded-ta border border-ink bg-cream px-4 py-3 text-sm">
                            Tidak ada riwayat medis, alergi, maupun pantangan makanan khusus.
                        </p>
                    @else
                        <dl class="grid items-start gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                            <div class="grid gap-0.5">
                                <dt class="text-muted">Riwayat medis</dt>
                                <dd class="whitespace-pre-line font-semibold">{{ $isi($catatan->riwayat_medis) }}</dd>
                            </div>
                            <div class="grid gap-0.5">
                                <dt class="text-muted">Alergi</dt>
                                <dd class="whitespace-pre-line font-semibold">{{ $isi($catatan->alergi) }}</dd>
                            </div>
                            <div class="grid gap-0.5">
                                <dt class="text-muted">Pantangan makanan</dt>
                                <dd class="whitespace-pre-line font-semibold">{{ $isi($catatan->pantangan_makanan) }}</dd>
                            </div>
                            <div class="grid gap-0.5">
                                <dt class="text-muted">Catatan lain</dt>
                                <dd class="whitespace-pre-line font-semibold">{{ $isi($catatan->catatan) }}</dd>
                            </div>
                        </dl>
                    @endif

                    <p class="text-xs text-muted">
                        Terakhir diperbarui {{ $tanggal($catatan->updated_at) }}
                    </p>
                @else
                    <p class="rounded-ta border-[1.5px] border-dashed border-ink bg-cream px-4 py-4 text-center text-sm text-muted">
                        Catatan kesehatan belum diisi.
                    </p>
                @endif
            </div>
        </article>
    @empty
        <div class="grid justify-items-center gap-2 rounded-ta border-[1.5px] border-dashed border-ink bg-cream p-8 text-center">
            <span class="grid size-14 place-items-center rounded-full border-[1.5px] border-ink bg-paper" aria-hidden="true">
                <x-ikon e="📋" class="size-7" />
            </span>
            <p class="font-semibold">Belum ada data anak.</p>
            <p class="max-w-md text-sm text-muted">Catatan kesehatan akan muncul di sini setelah Anda membuat pendaftaran dan menambahkan data anak.</p>
            @if (auth()->user()?->can('kelola pendaftaran sendiri'))
                <a href="{{ route('orang-tua.pendaftaran.buat') }}"
                    class="mt-2 inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5">
                    Buat pendaftaran
                </a>
            @endif
        </div>
    @endforelse

    @if ($anakDihapus?->catatanKesehatan)
        <x-konfirmasi-hapus judul="Hapus catatan kesehatan?" tombol="Ya, hapus">
            <p>Catatan kesehatan {{ $anakDihapus->nama_lengkap }} akan dihapus. Anda dapat mengisinya kembali setelah penghapusan.</p>
            @if ($anakDihapus->pendaftaran?->status === 'menunggu_verifikasi')
                <p class="mt-2">Pendaftaran akan kembali ke Draft sampai catatan kesehatan diisi lagi.</p>
            @endif
        </x-konfirmasi-hapus>
    @endif
</div>
