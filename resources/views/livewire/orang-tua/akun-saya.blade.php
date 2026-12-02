@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
@endphp

<div class="grid gap-6">
    <div>
        <h1 class="text-4xl font-bold leading-tight">Akun Saya</h1>
        <p class="text-muted">Lihat dan perbarui informasi login akun Anda agar selalu terbaru.</p>
    </div>

    @if (session('sukses'))
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="✅" /></span>
            <span><b>Berhasil.</b> {{ session('sukses') }}</span>
        </div>
    @endif

    {{-- Ringkasan info akun --}}
    <div class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-cream p-5 sm:grid-cols-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Peran Akun</p>
            <div class="mt-1">
                <span class="inline-flex items-center rounded-full border border-ink bg-mint px-3 py-1 text-xs font-semibold">
                    Orang Tua
                </span>
            </div>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Status Akun</p>
            <div class="mt-1">
                <span class="inline-flex items-center rounded-full border border-ink bg-mint px-3 py-1 text-xs font-semibold">
                    {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Terakhir Login</p>
            <p class="mt-1 text-sm font-semibold">
                {{ $user->terakhir_login ? $user->terakhir_login->format('d M Y, H:i') : 'Baru saja' }}
            </p>
        </div>
    </div>

    {{-- Form ubah data akun --}}
    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="nama" class="text-sm font-semibold">Nama lengkap</label>
                <input id="nama" type="text" wire:model="nama" maxlength="100" class="{{ $input }}">
                @error('nama') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="email" class="text-sm font-semibold">Alamat email</label>
                <input id="email" type="email" wire:model="email" maxlength="150" autocomplete="email" class="{{ $input }}">
                @error('email') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="border-t border-ink/20 pt-4">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-muted">Ubah kata sandi (opsional)</p>
            <div class="grid gap-5">
                <div class="grid gap-1.5 sm:max-w-md">
                    <label for="current_password" class="text-sm font-semibold">Kata sandi saat ini</label>
                    <input id="current_password" type="password" wire:model="current_password"
                        placeholder="Wajib diisi jika ingin mengubah kata sandi" autocomplete="current-password" class="{{ $input }}">
                    @error('current_password') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <label for="password" class="text-sm font-semibold">Kata sandi baru</label>
                        <input id="password" type="password" wire:model="password"
                            placeholder="Minimal 8 karakter" autocomplete="new-password" class="{{ $input }}">
                        <span class="text-xs text-muted">Kosongkan jika tidak ingin mengubah kata sandi.</span>
                        @error('password') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid gap-1.5">
                        <label for="password_confirmation" class="text-sm font-semibold">Konfirmasi kata sandi baru</label>
                        <input id="password_confirmation" type="password" wire:model="password_confirmation"
                            placeholder="Ulangi kata sandi baru" autocomplete="new-password" class="{{ $input }}">
                    </div>
                </div>
            </div>
        </div>

        <div>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan perubahan</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
        </div>
    </form>
</div>
