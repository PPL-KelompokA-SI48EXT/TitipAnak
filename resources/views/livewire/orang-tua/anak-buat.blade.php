@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
@endphp

<div class="grid gap-6">
    <div class="grid gap-3">
        <a href="{{ route('orang-tua.pendaftaran.detail', $pendaftaran) }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline">
            ← Kembali ke Status Pendaftaran
        </a>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold leading-tight">Tambah Data Anak</h1>
                <p class="text-muted">Lengkapi identitas anak untuk pendaftaran paket {{ $pendaftaran->paketLayanan->nama }}.</p>
            </div>
            <x-pendaftaran.status-badge :status="$pendaftaran->status" class="text-sm" />
        </div>
    </div>

    <div role="note" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-blue px-4 py-3 text-sm">
        <span aria-hidden="true">ℹ️</span>
        <span><b>Kelompok usia belum perlu dipilih.</b> Admin akan menetapkan kelompok usia anak saat pendaftaran diverifikasi.</span>
    </div>

    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="grid gap-1.5">
            <label for="nama_lengkap" class="text-sm font-semibold">Nama lengkap anak</label>
            <input id="nama_lengkap" type="text" wire:model="nama_lengkap" maxlength="100" autocomplete="name"
                placeholder="Contoh: Aisyah Putri Santoso"
                @error('nama_lengkap') aria-invalid="true" aria-describedby="nama_lengkap-error" @enderror
                class="{{ $input }} @error('nama_lengkap') border-[#C2371A] bg-[#FFF1EC] @enderror">
            @error('nama_lengkap')
                <span id="nama_lengkap-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
            @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="tanggal_lahir" class="text-sm font-semibold">Tanggal lahir</label>
                <input id="tanggal_lahir" type="date" wire:model="tanggal_lahir" max="{{ today()->toDateString() }}"
                    aria-describedby="tanggal_lahir-hint @error('tanggal_lahir') tanggal_lahir-error @enderror"
                    @error('tanggal_lahir') aria-invalid="true" @enderror
                    class="{{ $input }} @error('tanggal_lahir') border-[#C2371A] bg-[#FFF1EC] @enderror">
                <span id="tanggal_lahir-hint" class="text-xs text-muted">Digunakan Admin sebagai acuan penetapan kelompok usia.</span>
                @error('tanggal_lahir')
                    <span id="tanggal_lahir-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                @enderror
            </div>

            <fieldset class="grid content-start gap-2">
                <legend class="text-sm font-semibold">Jenis kelamin</legend>
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($jenisKelaminList as $kode => $label)
                        <label wire:key="jk-{{ $kode }}"
                            class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 transition hover:bg-cream has-[:checked]:bg-yellow">
                            <input type="radio" wire:model="jenis_kelamin" value="{{ $kode }}" class="accent-ink">
                            <span class="text-sm font-semibold">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('jenis_kelamin')
                    <span id="jenis_kelamin-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                @enderror
            </fieldset>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                class="inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5 disabled:translate-y-0 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan data anak</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
            <a href="{{ route('orang-tua.pendaftaran.detail', $pendaftaran) }}"
                class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-2.5 text-sm font-semibold transition hover:bg-cream">
                Batal
            </a>
        </div>
    </form>
</div>
