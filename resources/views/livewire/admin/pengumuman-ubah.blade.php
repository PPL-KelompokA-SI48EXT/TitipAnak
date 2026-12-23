
<div class="grid gap-6">
    {{-- Header halaman --}}
    <div>
        <h1 class="text-4xl font-bold leading-tight">Ubah Pengumuman</h1>
        <p class="text-muted">
            Perbarui informasi pengumuman jika terdapat perubahan.
        </p>
    </div>

    {{-- Notifikasi berhasil --}}
    @if (session()->has('sukses'))
        <div class="rounded-ta border-[1.5px] border-ink bg-mint p-4 text-sm font-semibold">
            {{ session('sukses') }}
        </div>
    @endif

    {{-- Form ubah pengumuman --}}
    <form wire:submit="simpan"
        class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">

        {{-- Judul --}}
        <div class="grid gap-2">
            <label for="judul" class="text-sm font-semibold">
                Judul Pengumuman
            </label>
            <input
                id="judul"
                type="text"
                wire:model="judul"
                maxlength="150"
                class="w-full rounded-ta border-[1.5px] border-ink bg-white px-4 py-3"
            >
            @error('judul')
                <p class="text-sm font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Isi --}}
        <div class="grid gap-2">
            <label for="isi" class="text-sm font-semibold">
                Isi Pengumuman
            </label>
            <textarea
                id="isi"
                wire:model="isi"
                rows="6"
                class="w-full rounded-ta border-[1.5px] border-ink bg-white px-4 py-3"
            ></textarea>
            @error('isi')
                <p class="text-sm font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Status Pengumuman --}}
        <div class="grid gap-2">
            <label for="status" class="text-sm font-semibold">
                Status Pengumuman
            </label>

            <select
                id="status"
                wire:model="status"
                class="w-full rounded-ta border-[1.5px] border-ink bg-white px-4 py-3"
            >
                <option value="draf">Draft</option>
                <option value="terbit">Terbit</option>
            </select>

            @error('status')
                <p class="text-sm font-semibold text-red-600">{{ $message }}</p>
            @enderror

            <p class="text-xs text-muted">
                Draft hanya tersimpan di halaman Admin. Terbit akan ditampilkan kepada Pengasuh dan Orang Tua.
            </p>
        </div>

        {{-- Tombol --}}
        <div class="flex justify-end gap-3">
            <a
                href="{{ route('admin.pengumuman.index') }}"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-3 text-sm font-semibold"
            >
                Batal
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-sm font-semibold"
            >
                <span wire:loading.remove wire:target="simpan">Simpan Perubahan</span>
                <span wire:loading wire:target="simpan">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
