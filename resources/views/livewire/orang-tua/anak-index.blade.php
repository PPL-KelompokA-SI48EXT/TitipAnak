<div class="grid gap-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Data Anak</h1>
            <p class="text-muted">Lihat identitas, kelompok usia, dan status anak Anda yang terdaftar.</p>
        </div>
        @if (auth()->user()?->can('kelola pendaftaran sendiri'))
            <a href="{{ route('orang-tua.pendaftaran.index') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-2.5 text-sm font-semibold transition hover:bg-cream">
                Lihat pendaftaran saya
            </a>
        @endif
    </div>

    @if (session('sukses'))
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <x-ikon e="✅" />
            <span><b>Berhasil.</b> {{ session('sukses') }}</span>
        </div>
    @endif

    @if (session('galat'))
        <div role="alert" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-coral px-4 py-3 text-sm">
            <x-ikon e="⚠️" />
            <span><b>Perhatian.</b> {{ session('galat') }}</span>
        </div>
    @endif

    @if ($pendaftaranTanpaAnak->isNotEmpty())
        <div role="note" class="flex flex-wrap items-center justify-between gap-3 rounded-ta border-[1.5px] border-ink bg-blue px-4 py-3 text-sm">
            <div class="flex items-start gap-3">
                <x-ikon e="ℹ️" />
                <span>
                    <b>Ada {{ $pendaftaranTanpaAnak->count() }} pendaftaran Draft yang belum memiliki data anak.</b>
                    Lengkapi data anak agar pendaftaran dapat diteruskan ke Admin.
                </span>
            </div>
            @if ($pendaftaranTanpaAnak->count() === 1)
                <a href="{{ route('orang-tua.anak.buat', $pendaftaranTanpaAnak->first()) }}"
                    class="inline-flex min-h-11 items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                    Tambah data anak
                </a>
            @elseif (auth()->user()?->can('kelola pendaftaran sendiri'))
                <a href="{{ route('orang-tua.pendaftaran.index') }}"
                    class="inline-flex min-h-11 items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                    Pilih pendaftaran
                </a>
            @endif
        </div>
    @endif

    @forelse ($anak as $a)
        @php
            $usia = $a->usiaLabel();
        @endphp
        <article wire:key="anak-{{ $a->id }}"
            class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="grid gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold">{{ $a->nama_lengkap }}</h2>
                        <x-anak.status-badge :status="$a->status" />
                    </div>
                    <p class="text-sm text-muted">
                        {{ $a->labelJenisKelamin() }}
                        @if ($usia) · Usia {{ $usia }} @endif
                    </p>
                </div>

                <a href="{{ route('orang-tua.anak.detail', $a) }}"
                    class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream"
                    aria-label="Lihat detail data anak {{ $a->nama_lengkap }}">
                    Lihat detail
                </a>
            </div>

            <dl class="grid gap-x-6 gap-y-3 border-t border-ink/20 pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div class="grid gap-0.5">
                    <dt class="text-muted">Tanggal lahir</dt>
                    <dd class="font-semibold">{{ $a->tanggal_lahir?->translatedFormat('d M Y') ?? '—' }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Kelompok usia</dt>
                    <dd class="font-semibold">{{ $a->kelompokUsia?->nama ?? 'Belum ditetapkan' }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Paket layanan</dt>
                    <dd class="font-semibold">{{ $a->pendaftaran?->paketLayanan?->nama ?? '—' }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Status pendaftaran</dt>
                    <dd>
                        @if ($a->pendaftaran)
                            <x-pendaftaran.status-badge :status="$a->pendaftaran->status" />
                        @else
                            <span class="font-semibold">—</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </article>
    @empty
        <div class="grid justify-items-center gap-2 rounded-ta border-[1.5px] border-dashed border-ink bg-cream p-8 text-center">
            <span class="grid size-14 place-items-center rounded-full border-[1.5px] border-ink bg-paper" aria-hidden="true">
                <x-ikon e="🧒" class="size-7" />
            </span>
            <p class="font-semibold">Belum ada data anak.</p>
            <p class="max-w-md text-sm text-muted">Data anak akan muncul di sini setelah Anda membuat pendaftaran dan mengisi identitas anak.</p>
            @if (auth()->user()?->can('kelola pendaftaran sendiri'))
                <a href="{{ route('orang-tua.pendaftaran.buat') }}"
                    class="mt-2 inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5">
                    Buat pendaftaran
                </a>
            @endif
        </div>
    @endforelse
</div>
