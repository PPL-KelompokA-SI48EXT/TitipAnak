@php
    $input = 'rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
    $adaFilter = $statusAktif !== '' || $kelompokAktif !== '' || trim($q) !== '';

    $tab = ['' => 'Semua'] + collect(\App\Livewire\Admin\AnakIndex::STATUS_URUT)
        ->mapWithKeys(fn ($s) => [$s => \App\Models\Anak::STATUS[$s]])
        ->all();
@endphp

<div class="grid gap-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Data Anak</h1>
            <p class="text-muted">Pantau seluruh data anak, kelompok usia, orang tua, dan status keaktifannya.</p>
        </div>
        <span class="inline-flex rounded-full border border-ink bg-mint px-3 py-1 text-sm font-semibold">
            {{ $jumlah['aktif'] ?? 0 }} anak aktif
        </span>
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

    {{-- Tab status --}}
    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status anak">
        @foreach ($tab as $kode => $label)
            <button type="button" wire:click="pilihStatus('{{ $kode }}')" aria-pressed="{{ $statusAktif === $kode ? 'true' : 'false' }}"
                wire:key="tab-{{ $kode ?: 'semua' }}"
                class="inline-flex min-h-11 items-center gap-2 rounded-full border-[1.5px] border-ink px-4 py-2 text-sm font-semibold transition {{ $statusAktif === $kode ? 'bg-ink text-paper' : 'bg-paper hover:bg-cream' }}">
                {{ $label }}
                <span class="rounded-full border border-current px-2 text-xs">{{ $kode === '' ? $jumlahSemua : ($jumlah[$kode] ?? 0) }}</span>
            </button>
        @endforeach
    </div>

    {{-- Pencarian & filter kelompok usia --}}
    <div class="flex flex-wrap items-center gap-3">
        <label class="relative min-w-56 flex-1">
            <span class="sr-only">Cari nama anak atau orang tua</span>
            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" aria-hidden="true"><x-ikon e="🔍" /></span>
            <input type="search" wire:model.live.debounce.300ms="q" placeholder="Cari nama anak atau orang tua…" autocomplete="off"
                class="{{ $input }} w-full pl-10">
        </label>

        <label class="min-w-48">
            <span class="sr-only">Filter kelompok usia</span>
            <select wire:model.live="kelompok" aria-label="Filter kelompok usia" class="{{ $input }} w-full text-sm font-medium">
                <option value="">Semua kelompok usia</option>
                <option value="belum">Belum ditetapkan</option>
                @foreach ($kelompokList as $k)
                    <option value="{{ $k->id }}" wire:key="filter-kelompok-{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
        </label>

        @if ($adaFilter)
            <button type="button" wire:click="resetFilter"
                class="min-h-11 rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2.5 text-sm font-semibold transition hover:bg-cream">Reset filter</button>
        @endif
    </div>

    @if ($anak->isEmpty())
        <div class="grid justify-items-center gap-1 rounded-ta border-[1.5px] border-dashed border-ink bg-cream p-8 text-center">
            <span class="text-3xl" aria-hidden="true"><x-ikon :e="$jumlahSemua === 0 ? '🧒' : '🔎'" /></span>
            <p class="text-xl font-bold">{{ $jumlahSemua === 0 ? 'Belum ada data anak' : 'Tidak ada hasil' }}</p>
            <p class="text-sm text-muted">
                {{ $jumlahSemua === 0
                    ? 'Data anak akan muncul di sini setelah orang tua mengisi data anak pada pendaftaran.'
                    : 'Coba ubah filter atau kata kunci pencarian.' }}
            </p>
            @if ($adaFilter && $jumlahSemua > 0)
                <button type="button" wire:click="resetFilter"
                    class="mt-3 min-h-11 rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2.5 text-sm font-semibold transition hover:bg-cream">Reset filter</button>
            @endif
        </div>
    @else
        <div class="relative overflow-x-auto rounded-ta border-[1.5px] border-ink bg-paper">
            <table class="w-full border-collapse text-sm">
                <caption class="sr-only">Daftar seluruh anak yang terdaftar</caption>
                <thead>
                    <tr class="bg-yellow text-left">
                        <th scope="col" class="whitespace-nowrap border-b-[1.5px] border-ink px-4 py-3 font-bold">Anak</th>
                        <th scope="col" class="whitespace-nowrap border-b-[1.5px] border-ink px-4 py-3 font-bold">Orang tua</th>
                        <th scope="col" class="whitespace-nowrap border-b-[1.5px] border-ink px-4 py-3 font-bold">Kelompok usia</th>
                        <th scope="col" class="whitespace-nowrap border-b-[1.5px] border-ink px-4 py-3 font-bold">Paket</th>
                        <th scope="col" class="whitespace-nowrap border-b-[1.5px] border-ink px-4 py-3 font-bold">Status</th>
                        <th scope="col" class="border-b-[1.5px] border-ink px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($anak as $a)
                        @php $usia = $a->usiaLabel(); @endphp
                        <tr wire:key="anak-{{ $a->id }}" class="border-b border-ink last:border-b-0 even:bg-cream">
                            <td class="min-w-44 px-4 py-3">
                                <p class="font-semibold">{{ $a->nama_lengkap }}</p>
                                <p class="whitespace-nowrap text-xs text-muted">
                                    {{ $a->labelJenisKelamin() }}@if ($usia) · {{ $usia }}@endif
                                </p>
                            </td>
                            <td class="min-w-44 px-4 py-3">
                                <p class="font-semibold">{{ $a->orangTua?->nama ?? '—' }}</p>
                                <p class="text-xs text-muted">{{ $a->orangTua?->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($a->kelompokUsia)
                                    <span class="font-medium">{{ $a->kelompokUsia->nama }}</span>
                                @else
                                    <span class="text-muted">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $a->pendaftaran?->paketLayanan?->nama ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <x-anak.status-badge :status="$a->status" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.anak.detail', $a) }}"
                                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-xs font-semibold transition hover:-translate-y-0.5 hover:bg-cream"
                                        aria-label="Lihat detail data anak {{ $a->nama_lengkap }}">
                                        Detail
                                    </a>
                                    <a href="{{ route('admin.anak.ubah', $a) }}"
                                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 text-xs font-semibold transition hover:-translate-y-0.5"
                                        aria-label="Ubah data anak {{ $a->nama_lengkap }}">
                                        Ubah
                                    </a>
                                    @if ($a->bisaDihapus())
                                        <button type="button" wire:click="konfirmasiHapus({{ $a->id }})"
                                            class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-coral px-4 py-2 text-xs font-semibold transition hover:-translate-y-0.5"
                                            aria-label="Hapus data anak {{ $a->nama_lengkap }}">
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

        @if ($anak->hasPages())
            <div>{{ $anak->links() }}</div>
        @endif
    @endif

    @if ($hapusAnak && $hapusAnak->bisaDihapus())
        <x-konfirmasi-hapus judul="Hapus data anak?" tombol="Ya, hapus">
            <x-anak.pesan-hapus :anak="$hapusAnak" />
        </x-konfirmasi-hapus>
    @endif
</div>
