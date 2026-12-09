@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
@endphp

<div class="grid gap-6">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-4xl font-bold leading-tight">Tambah Profil Orang Tua</h1>
            <p class="text-muted">Buatkan profil biodata dan kontak darurat untuk orang tua yang mendaftar langsung di tempat.</p>
        </div>

        <a href="{{ route('admin.profil-orang-tua.index') }}"
            class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5">
            ← Daftar Profil Orang Tua
        </a>
    </div>

    @if (session('sukses'))
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="✅" /></span>
            <span><b>Berhasil.</b> {{ session('sukses') }}</span>
        </div>
    @endif

    @if ($akunOrangTua->isEmpty())
        <div role="status" class="flex flex-wrap items-center justify-between gap-3 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-3 text-sm">
            <span>Semua akun orang tua sudah memiliki profil. Buat akun orang tua baru terlebih dahulu jika ingin menambahkan profil lain.</span>
            <a href="{{ route('admin.akun.buat') }}"
                class="inline-flex items-center rounded-ta border-[1.5px] border-ink bg-paper px-3 py-1.5 text-xs font-semibold hover:bg-cream">
                + Buat Akun Orang Tua
            </a>
        </div>
    @endif

    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="grid gap-1.5">
            <label for="pengguna_id" class="text-sm font-semibold">Akun orang tua</label>
            <select id="pengguna_id" wire:model.live="pengguna_id" class="{{ $input }}">
                <option value="">Pilih akun orang tua</option>
                @foreach ($akunOrangTua as $o)
                    <option value="{{ $o->id }}">{{ $o->nama }} ({{ $o->email }})</option>
                @endforeach
            </select>
            <span class="text-xs text-muted">Hanya menampilkan akun orang tua yang belum memiliki profil.</span>
            @error('pengguna_id') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
        </div>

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
            <button type="submit" wire:loading.attr="disabled" @disabled($akunOrangTua->isEmpty())
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5 disabled:cursor-not-allowed disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan profil orang tua</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
        </div>
    </form>
</div>
