<div class="grid gap-6">
    {{-- Header halaman --}}
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Daftar Profil Orang Tua</h1>
            <p class="text-muted">Lihat dan cari biodata, no. HP, pekerjaan, serta kontak darurat orang tua.</p>
        </div>

        <a href="{{ route('admin.profil-orang-tua.buat') }}"
            class="inline-flex items-center justify-center gap-2 rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5">
            <span>+ Tambah Profil</span>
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
            <span><b>Gagal.</b> {{ session('galat') }}</span>
        </div>
    @endif

    {{-- Ringkasan singkat --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="flex items-center gap-4 rounded-ta border-[1.5px] border-ink bg-mint p-5">
            <span class="grid size-12 shrink-0 place-items-center rounded-full border-[1.5px] border-ink bg-paper text-xl">
                <x-ikon e="👨‍👩‍👧" />
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide">Total Profil Orang Tua</p>
                <p class="text-2xl font-bold">{{ $total }} orang tua</p>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-ta border-[1.5px] border-ink bg-blue p-5">
            <span class="grid size-12 shrink-0 place-items-center rounded-full border-[1.5px] border-ink bg-paper text-xl">
                <x-ikon e="✅" />
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide">Akun Aktif</p>
                <p class="text-2xl font-bold">{{ $totalAktif }} aktif</p>
            </div>
        </div>
    </div>

    {{-- Toolbar pencarian & filter status --}}
    <div class="grid gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-4">
        <div class="flex flex-wrap items-center gap-3">
            <label class="relative flex min-w-[220px] flex-1 items-center" for="cari-orang-tua">
                <span class="pointer-events-none absolute left-3.5 text-base" aria-hidden="true"><x-ikon e="🔍" /></span>
                <input
                    id="cari-orang-tua"
                    type="search"
                    wire:model.live.debounce.300ms="q"
                    placeholder="Cari nama, no. HP, pekerjaan, kontak darurat, atau email…"
                    autocomplete="off"
                    class="w-full rounded-ta border-[1.5px] border-ink bg-paper py-2.5 pl-10 pr-10 text-sm focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow"
                />
                @if ($q !== '')
                    <button
                        type="button"
                        wire:click="$set('q', '')"
                        aria-label="Hapus pencarian"
                        class="absolute right-2.5 grid size-7 place-items-center rounded-full border border-ink bg-paper text-xs font-bold hover:bg-cream"
                    >✕</button>
                @endif
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status akun orang tua">
            @foreach (['' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $kode => $label)
                <button
                    type="button"
                    wire:click="setStatus('{{ $kode }}')"
                    aria-pressed="{{ $statusAktif === $kode ? 'true' : 'false' }}"
                    class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $statusAktif === $kode ? 'border-[1.5px] border-ink bg-yellow' : 'border-ink bg-paper hover:bg-cream' }}"
                >
                    {{ $label }}
                </button>
            @endforeach

            <span class="ml-auto text-xs text-muted">
                Menampilkan {{ $profil->total() }} dari {{ $total }} profil
            </span>
        </div>
    </div>

    {{-- Tabel profil orang tua --}}
    <div class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper">
        @if ($profil->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[840px] border-collapse text-left text-sm">
                    <thead class="bg-yellow">
                        <tr class="border-b-[1.5px] border-ink">
                            <th class="px-4 py-3 font-bold">Nama Lengkap</th>
                            <th class="px-4 py-3 font-bold">No. HP</th>
                            <th class="px-4 py-3 font-bold">Pekerjaan</th>
                            <th class="px-4 py-3 font-bold">Kontak Darurat</th>
                            <th class="px-4 py-3 font-bold">Alamat</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($profil as $item)
                            <tr class="{{ $loop->even ? 'bg-cream' : 'bg-paper' }} border-b border-ink/20 last:border-b-0">
                                <td class="px-4 py-3">
                                    <div class="font-semibold">{{ $item->nama_lengkap }}</div>
                                    <div class="text-xs text-muted">{{ $item->pengguna?->email }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->no_hp }}</td>
                                <td class="px-4 py-3">{{ $item->pekerjaan ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $item->kontak_darurat ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $item->alamat ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($item->pengguna?->aktif)
                                        <span class="inline-flex items-center rounded-full border border-ink bg-mint px-3 py-1 text-xs font-semibold">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-ink bg-coral px-3 py-1 text-xs font-semibold">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.profil-orang-tua.ubah', $item) }}"
                                            class="inline-flex items-center rounded-ta border-[1.5px] border-ink bg-paper px-3 py-1.5 text-xs font-semibold transition hover:-translate-y-0.5 hover:bg-cream">
                                            Ubah
                                        </a>
                                        @if (! $item->pengguna?->aktif)
                                            <button type="button" wire:click="konfirmasiHapus({{ $item->pengguna_id }})"
                                                aria-label="Hapus profil {{ $item->nama_lengkap }}"
                                                class="inline-flex items-center rounded-ta border-[1.5px] border-ink bg-coral px-3 py-1.5 text-xs font-semibold transition hover:-translate-y-0.5">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($profil->hasPages())
                <div class="border-t-[1.5px] border-ink bg-cream px-4 py-3">
                    {{ $profil->links() }}
                </div>
            @endif
        @elseif ($total === 0)
            <div class="grid justify-items-center gap-2 px-4 py-12 text-center">
                <span class="grid size-14 place-items-center rounded-full border-[1.5px] border-ink bg-cream text-2xl" aria-hidden="true">
                    <x-ikon e="👨‍👩‍👧" />
                </span>
                <p class="text-lg font-bold">Belum ada profil orang tua</p>
                <p class="text-sm text-muted">Tambahkan profil orang tua terlebih dahulu agar datanya tercatat.</p>
                <a href="{{ route('admin.profil-orang-tua.buat') }}"
                    class="mt-2 inline-flex items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold">
                    + Tambah Profil
                </a>
            </div>
        @else
            <div class="grid justify-items-center gap-2 px-4 py-12 text-center">
                <span class="grid size-14 place-items-center rounded-full border-[1.5px] border-ink bg-cream text-2xl" aria-hidden="true">
                    <x-ikon e="🔎" />
                </span>
                <p class="text-lg font-bold">Tidak ada hasil</p>
                <p class="text-sm text-muted">Coba kata kunci lain atau ubah filter status.</p>
                <button type="button" wire:click="resetFilter"
                    class="mt-2 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                    Reset filter
                </button>
            </div>
        @endif
    </div>

    @if ($hapusProfil)
        <x-konfirmasi-hapus judul="Hapus profil orang tua?" tombol="Ya, hapus">
            <p>
                Profil orang tua <b>{{ $hapusProfil->nama_lengkap }}</b>
                @if ($hapusProfil->pengguna?->email)
                    (<code>{{ $hapusProfil->pengguna->email }}</code>)
                @endif
                akan dihapus dari daftar profil orang tua.
            </p>
        </x-konfirmasi-hapus>
    @endif
</div>
