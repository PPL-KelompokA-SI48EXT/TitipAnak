<div class="grid gap-6">
    <div>
        <h1 class="text-4xl font-bold leading-tight">Buat Pendaftaran</h1>
        <p class="text-muted">Pilih paket layanan untuk memulai pendaftaran. Pendaftaran dimulai sebagai Draft.</p>
    </div>

    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        @if ($kelompokUsia->isNotEmpty())
            <div class="grid gap-1.5 sm:max-w-sm">
                <label for="filter_kelompok_usia_id" class="text-sm font-semibold">Filter kategori usia anak</label>
                <select id="filter_kelompok_usia_id" wire:model.live="filter_kelompok_usia_id"
                    class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-sm text-ink focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow">
                    <option value="">Semua kategori usia</option>
                    @foreach ($kelompokUsia as $ku)
                        <option value="{{ $ku->id }}">{{ $ku->nama }} ({{ $ku->usia_min_bulan }}–{{ $ku->usia_maks_bulan }} bln)</option>
                    @endforeach
                </select>
            </div>
        @endif

        <fieldset class="grid gap-3">
            <legend class="text-sm font-semibold">Paket layanan</legend>

            @forelse ($paket as $p)
                <label wire:key="opsi-paket-{{ $p->id }}" class="flex cursor-pointer gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-4 transition hover:bg-cream has-[:checked]:bg-yellow">
                    <input type="radio" wire:model="paket_layanan_id" value="{{ $p->id }}" class="mt-1 accent-ink">
                    <span class="grid gap-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $p->nama }} · Rp {{ number_format($p->harga, 0, ',', '.') }}</span>
                            <span class="inline-flex rounded-full border border-ink bg-blue/40 px-2 py-0.5 text-xs font-semibold text-ink">{{ $p->kelompokUsia?->nama ?? 'Semua usia' }}</span>
                            <span class="inline-flex rounded-full border border-ink bg-cream px-2 py-0.5 text-xs font-semibold text-ink">{{ $p->durasi_hari ?? 30 }} hari</span>
                        </span>
                        <span class="text-sm text-muted">{{ $p->deskripsi }}</span>
                    </span>
                </label>
            @empty
                <p class="rounded-ta border-[1.5px] border-dashed border-ink bg-cream p-4 text-sm">Belum ada paket layanan yang tersedia.</p>
            @endforelse

            @error('paket_layanan_id') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
        </fieldset>

        <div class="flex flex-wrap gap-3">
            <button type="submit"
                class="rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5">
                Simpan sebagai Draft
            </button>
            <a href="{{ route('orang-tua.pendaftaran.index') }}"
                class="inline-flex items-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-3 text-sm font-semibold transition hover:bg-cream">
                Batal
            </a>
        </div>
    </form>
</div>
