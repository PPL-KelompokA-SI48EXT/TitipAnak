@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
@endphp

<div class="grid gap-6">
    <div>
        <h1 class="text-4xl font-bold leading-tight">Profil Saya</h1>
        <p class="text-muted">Lihat dan perbarui biodata serta kontak darurat Anda agar daycare selalu dapat menghubungi Anda.</p>
    </div>

    @if (session('sukses'))
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="✅" /></span>
            <span><b>Berhasil.</b> {{ session('sukses') }}</span>
        </div>
    @endif

    @if ($profil)
        <div class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-cream p-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">No. HP Utama</p>
                <p class="mt-1 text-base font-bold">{{ $profil->no_hp }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Kontak Darurat Tercatat</p>
                <p class="mt-1 text-base font-bold">{{ $profil->kontak_darurat ?: 'Belum diisi' }}</p>
            </div>
        </div>
    @else
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="⏳" /></span>
            <span>Profil Anda belum dilengkapi. Silakan isi data di bawah ini dan simpan.</span>
        </div>
    @endif

    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="nama_lengkap" class="text-sm font-semibold">Nama lengkap</label>
                <input id="nama_lengkap" type="text" wire:model="nama_lengkap" maxlength="100"
                    placeholder="Contoh: Budi Santoso" class="{{ $input }}">
                @error('nama_lengkap') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="no_hp" class="text-sm font-semibold">No. HP</label>
                <input id="no_hp" type="tel" wire:model="no_hp" maxlength="20"
                    placeholder="Contoh: 081310000001" class="{{ $input }}">
                @error('no_hp') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="pekerjaan" class="text-sm font-semibold">Pekerjaan</label>
                <input id="pekerjaan" type="text" wire:model="pekerjaan" maxlength="100"
                    placeholder="Contoh: Karyawan Swasta" class="{{ $input }}">
                @error('pekerjaan') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="kontak_darurat" class="text-sm font-semibold">Kontak darurat</label>
                <input id="kontak_darurat" type="text" wire:model="kontak_darurat" maxlength="100"
                    placeholder="Contoh: Rina Santoso - 081399990001" class="{{ $input }}">
                <span class="text-xs text-muted">Tuliskan nama kerabat dan nomor yang bisa dihubungi saat darurat.</span>
                @error('kontak_darurat') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid gap-1.5">
            <label for="alamat" class="text-sm font-semibold">Alamat lengkap</label>
            <textarea id="alamat" wire:model="alamat" rows="3" maxlength="500"
                placeholder="Contoh: Jl. Dago No. 101, Bandung" class="{{ $input }}"></textarea>
            @error('alamat') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
        </div>

        <div>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan profil</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
        </div>
    </form>
</div>
