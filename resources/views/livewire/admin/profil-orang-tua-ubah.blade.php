@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
@endphp

<div class="grid gap-6">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Ubah Profil Orang Tua</h1>
            <p class="text-muted">
                Perbarui biodata orang tua <b>{{ $profilTarget->nama_lengkap }}</b>
                @if ($profilTarget->pengguna?->email)
                    ({{ $profilTarget->pengguna->email }})
                @endif
            </p>
        </div>

        <a href="{{ route('admin.profil-orang-tua.index') }}"
            class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5">
            ← Daftar Profil Orang Tua
        </a>
    </div>

    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="nama_lengkap" class="text-sm font-semibold">Nama lengkap</label>
                <input id="nama_lengkap" type="text" wire:model="nama_lengkap" maxlength="100" class="{{ $input }}">
                @error('nama_lengkap') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="no_hp" class="text-sm font-semibold">No. HP</label>
                <input id="no_hp" type="tel" wire:model="no_hp" maxlength="20" class="{{ $input }}">
                @error('no_hp') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="pekerjaan" class="text-sm font-semibold">Pekerjaan</label>
                <input id="pekerjaan" type="text" wire:model="pekerjaan" maxlength="100" class="{{ $input }}">
                @error('pekerjaan') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="kontak_darurat" class="text-sm font-semibold">Kontak darurat</label>
                <input id="kontak_darurat" type="text" wire:model="kontak_darurat" maxlength="100" class="{{ $input }}">
                @error('kontak_darurat') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid gap-1.5">
            <label for="alamat" class="text-sm font-semibold">Alamat lengkap</label>
            <textarea id="alamat" wire:model="alamat" rows="3" maxlength="500" class="{{ $input }}"></textarea>
            @error('alamat') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan perubahan</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>

            <a href="{{ route('admin.profil-orang-tua.index') }}"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5">
                Batal
            </a>
        </div>
    </form>
</div>
