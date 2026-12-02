<div class="grid gap-6">
    {{-- Header halaman --}}
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Daftar Akun Pengguna</h1>
            <p class="text-muted">Cari dan filter akun Admin, Pengasuh, serta Orang Tua yang terdaftar di sistem.</p>
        </div>

        <a href="{{ route('admin.akun.buat') }}"
            class="inline-flex items-center justify-center gap-2 rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5">
            <span>+ Buat Akun</span>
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

    {{-- Toolbar pencarian & filter peran --}}
    <div class="grid gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-4">
        <div class="flex flex-wrap items-center gap-3">
            <label class="relative flex min-w-[220px] flex-1 items-center" for="cari-akun">
                <span class="pointer-events-none absolute left-3.5 text-base" aria-hidden="true"><x-ikon e="🔍" /></span>
                <input
                    id="cari-akun"
                    type="search"
                    wire:model.live.debounce.300ms="q"
                    placeholder="Cari nama atau email…"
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

            <select
                wire:model.live="peran"
                aria-label="Filter peran"
                class="rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-sm font-medium focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow"
            >
                <option value="">Semua peran</option>
                @foreach ($roles as $key => $info)
                    <option value="{{ $key }}">{{ $info['label'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter cepat peran">
            <button
                type="button"
                wire:click="setPeran('')"
                aria-pressed="{{ $peranAktif === '' ? 'true' : 'false' }}"
                class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $peranAktif === '' ? 'border-[1.5px] border-ink bg-yellow' : 'border-ink bg-paper hover:bg-cream' }}"
            >
                Semua
            </button>

            @foreach ($roles as $key => $info)
                <button
                    type="button"
                    wire:click="setPeran('{{ $key }}')"
                    aria-pressed="{{ $peranAktif === $key ? 'true' : 'false' }}"
                    class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $peranAktif === $key ? 'border-[1.5px] border-ink '.$info['badge'] : 'border-ink bg-paper hover:bg-cream' }}"
                >
                    {{ $info['label'] }}
                </button>
            @endforeach

            <span class="ml-auto text-xs text-muted">
                Menampilkan {{ $akun->total() }} dari {{ $total }} akun
            </span>
        </div>
    </div>

    {{-- Tabel daftar akun --}}
    <div class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper">
        @if ($akun->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                    <thead class="bg-yellow">
                        <tr class="border-b-[1.5px] border-ink">
                            <th class="px-4 py-3 font-bold">Nama</th>
                            <th class="px-4 py-3 font-bold">Email</th>
                            <th class="px-4 py-3 font-bold">Peran</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Terakhir Login</th>
                            <th class="px-4 py-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($akun as $u)
                            @php
                                $roleName = $u->roles->first()?->name;
                                $roleInfo = $roles[$roleName] ?? ['label' => 'Tanpa peran', 'badge' => 'bg-cream'];
                            @endphp
                            <tr class="{{ $loop->even ? 'bg-cream' : 'bg-paper' }} border-b border-ink/20 last:border-b-0">
                                <td class="px-4 py-3 font-semibold">{{ $u->nama }}</td>
                                <td class="px-4 py-3 text-muted">{{ $u->email }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full border border-ink px-3 py-1 text-xs font-semibold {{ $roleInfo['badge'] }}">
                                        {{ $roleInfo['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($u->aktif)
                                        <span class="inline-flex items-center rounded-full border border-ink bg-mint px-3 py-1 text-xs font-semibold">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border border-ink bg-coral px-3 py-1 text-xs font-semibold">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-muted">
                                    {{ $u->terakhir_login ? $u->terakhir_login->format('d M Y, H:i') : 'Belum pernah' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.akun.ubah', $u) }}"
                                            class="inline-flex items-center rounded-ta border-[1.5px] border-ink bg-paper px-3 py-1.5 text-xs font-semibold transition hover:-translate-y-0.5 hover:bg-cream">
                                            Ubah
                                        </a>
                                        @if (auth()->id() !== $u->id)
                                            <button type="button" wire:click="konfirmasiHapus({{ $u->id }})"
                                                aria-label="Hapus akun {{ $u->nama }}"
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

            @if ($akun->hasPages())
                <div class="border-t-[1.5px] border-ink bg-cream px-4 py-3">
                    {{ $akun->links() }}
                </div>
            @endif
        @elseif ($total === 0)
            <div class="grid justify-items-center gap-2 px-4 py-12 text-center">
                <span class="grid size-14 place-items-center rounded-full border-[1.5px] border-ink bg-cream text-2xl" aria-hidden="true">
                    <x-ikon e="👥" />
                </span>
                <p class="text-lg font-bold">Belum ada akun pengguna</p>
                <p class="text-sm text-muted">Tambahkan akun Pengasuh atau Orang Tua terlebih dahulu.</p>
                <a href="{{ route('admin.akun.buat') }}"
                    class="mt-2 inline-flex items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold">
                    + Buat Akun
                </a>
            </div>
        @else
            <div class="grid justify-items-center gap-2 px-4 py-12 text-center">
                <span class="grid size-14 place-items-center rounded-full border-[1.5px] border-ink bg-cream text-2xl" aria-hidden="true">
                    <x-ikon e="🔎" />
                </span>
                <p class="text-lg font-bold">Tidak ada hasil</p>
                <p class="text-sm text-muted">Coba kata kunci lain atau ubah filter peran.</p>
                <button type="button" wire:click="resetFilter"
                    class="mt-2 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                    Reset filter
                </button>
            </div>
        @endif
    </div>

    @if ($hapusAkun)
        <x-konfirmasi-hapus judul="Hapus akun pengguna?" tombol="Ya, hapus">
            <p>
                Akun <b>{{ $hapusAkun->nama }}</b> (<code>{{ $hapusAkun->email }}</code>) akan dihapus dan tidak dapat digunakan untuk masuk lagi.
            </p>
        </x-konfirmasi-hapus>
    @endif
</div>
