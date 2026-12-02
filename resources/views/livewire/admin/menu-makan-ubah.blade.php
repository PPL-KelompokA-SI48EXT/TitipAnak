
<div class="grid gap-6">
    {{-- Judul halaman --}}
    <div>
        <h1 class="text-4xl font-bold leading-tight">Ubah Menu Makan</h1>
        <p class="text-muted">
            Perbarui menu makanan jika terdapat perubahan bahan atau jadwal.
        </p>
    </div>

    {{-- Notifikasi berhasil --}}
    @if (session()->has('sukses'))
        <div class="rounded-ta border-[1.5px] border-ink bg-mint p-4 text-sm font-semibold">
            {{ session('sukses') }}
        </div>
    @endif

    {{-- Form ubah menu --}}
    <form wire:submit="simpan"
        class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">

        {{-- Tanggal --}}
        <div class="grid gap-2">
            <label for="tanggal" class="text-sm font-semibold">
                Tanggal Menu
            </label>
            <input
                id="tanggal"
                type="date"
                wire:model="tanggal"
                class="w-full rounded-ta border-[1.5px] border-ink bg-white px-4 py-3 text-sm"
            >
            @error('tanggal')
                <p class="text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Waktu makan --}}
        <div class="grid gap-2">
            <label for="waktu_makan" class="text-sm font-semibold">
                Waktu Makan
            </label>
            <select
                id="waktu_makan"
                wire:model="waktu_makan"
                class="w-full rounded-ta border-[1.5px] border-ink bg-white px-4 py-3 text-sm"
            >
                <option value="sarapan">Sarapan</option>
                <option value="makan_siang">Makan Siang</option>
                <option value="camilan">Camilan</option>
            </select>
            @error('waktu_makan')
                <p class="text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Nama menu --}}
        <div class="grid gap-2">
            <label for="nama_menu" class="text-sm font-semibold">
                Nama Menu
            </label>
            <input
                id="nama_menu"
                type="text"
                wire:model="nama_menu"
                maxlength="150"
                placeholder="Contoh: Nasi, ayam kecap, dan sayur sop"
                class="w-full rounded-ta border-[1.5px] border-ink bg-white px-4 py-3 text-sm"
            >
            @error('nama_menu')
                <p class="text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Deskripsi --}}
        <div class="grid gap-2">
            <label for="deskripsi" class="text-sm font-semibold">
                Deskripsi <span class="font-normal text-muted">(Opsional)</span>
            </label>
            <textarea
                id="deskripsi"
                wire:model="deskripsi"
                rows="4"
                placeholder="Perbarui keterangan menu jika diperlukan..."
                class="w-full rounded-ta border-[1.5px] border-ink bg-white px-4 py-3 text-sm"
            ></textarea>
            @error('deskripsi')
                <p class="text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Tombol aksi --}}
        <div class="flex justify-end gap-3 border-t border-ink/20 pt-5">
            <a
                href="{{ route('admin.menu-makan.index') }}"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-white px-5 py-3 text-sm font-semibold"
            >
                Batal
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="simpan"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5 disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="simpan">
                    Simpan Perubahan
                </span>
                <span wire:loading wire:target="simpan">
                    Menyimpan...
                </span>
            </button>
        </div>
    </form>
</div>
