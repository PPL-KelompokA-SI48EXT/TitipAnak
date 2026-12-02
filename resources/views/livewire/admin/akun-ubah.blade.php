@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
@endphp

<div class="grid gap-6">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Ubah Akun Pengguna</h1>
            <p class="text-muted">Perbarui email, peran, dan status aktif akun <b>{{ $akunTarget->nama }}</b>.</p>
        </div>

        <a href="{{ route('admin.akun.index') }}"
            class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5">
            ← Daftar Akun
        </a>
    </div>

    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="nama" class="text-sm font-semibold">Nama lengkap</label>
                <input id="nama" type="text" wire:model="nama" maxlength="100" class="{{ $input }}">
                @error('nama') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="email" class="text-sm font-semibold">Alamat email</label>
                <input id="email" type="email" wire:model="email" maxlength="150" autocomplete="off" class="{{ $input }}">
                @error('email') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid gap-1.5">
            <label for="role" class="text-sm font-semibold">Peran akun</label>
            <select id="role" wire:model="role" class="{{ $input }}">
                <option value="">Pilih peran</option>
                @foreach ($roles as $key => $info)
                    <option value="{{ $key }}">{{ $info['label'] }}</option>
                @endforeach
            </select>
            @error('role') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
        </div>

        <div class="grid gap-1.5">
            <label for="aktif" class="inline-flex cursor-pointer items-center gap-2.5 select-none">
                <input id="aktif" type="checkbox" wire:model="aktif"
                    class="size-4 rounded border-[1.5px] border-ink accent-yellow focus:ring-0">
                <span class="text-sm font-medium">Akun aktif (pengguna dapat masuk ke sistem)</span>
            </label>
            @error('aktif') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
        </div>

        <div class="border-t border-ink/20 pt-4">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-muted">Ubah kata sandi (opsional)</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <label for="password" class="text-sm font-semibold">Kata sandi baru</label>
                    <input id="password" type="password" wire:model="password"
                        placeholder="Kosongkan jika tidak diubah" autocomplete="new-password" class="{{ $input }}">
                    @error('password') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
                </div>

                <div class="grid gap-1.5">
                    <label for="password_confirmation" class="text-sm font-semibold">Konfirmasi kata sandi baru</label>
                    <input id="password_confirmation" type="password" wire:model="password_confirmation"
                        placeholder="Ulangi kata sandi baru" autocomplete="new-password" class="{{ $input }}">
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan perubahan</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>

            <a href="{{ route('admin.akun.index') }}"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5">
                Batal
            </a>
        </div>
    </form>
</div>
