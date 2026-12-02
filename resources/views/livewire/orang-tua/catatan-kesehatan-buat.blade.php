@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
    $usia = $anak->usiaLabel();
@endphp

<div class="grid gap-6">
    <div class="grid gap-3">
        <a href="{{ $kembaliUrl }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline">
            ← {{ $kembaliLabel }}
        </a>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold leading-tight">Isi Catatan Kesehatan</h1>
                <p class="text-muted">
                    Lengkapi riwayat medis, alergi, dan pantangan makanan untuk {{ $anak->nama_lengkap }}@if ($usia) ({{ $usia }})@endif.
                </p>
            </div>
            <x-anak.status-badge :status="$anak->status" class="text-sm" />
        </div>
    </div>

    <div role="note" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-blue px-4 py-3 text-sm">
        <span aria-hidden="true"><x-ikon e="ℹ️" /></span>
        <span>
            @if ($pendaftaranDraft)
                <b>Syarat kelengkapan pendaftaran.</b> Pengasuh menggunakan catatan ini untuk merawat anak dengan aman. Jika seluruh kelengkapan terpenuhi, pendaftaran otomatis diteruskan ke Admin.
            @else
                <b>Informasi penting untuk pengasuh.</b> Catatan kesehatan membantu pengasuh menghindari pemicu alergi dan menangani kondisi khusus anak dengan aman.
            @endif
        </span>
    </div>

    <form wire:submit="simpan" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid content-start gap-1.5">
                <label for="riwayat_medis" class="text-sm font-semibold">
                    Riwayat medis <span class="font-normal text-muted">(opsional)</span>
                </label>
                <textarea id="riwayat_medis" wire:model="riwayat_medis" rows="3" maxlength="{{ $maksKarakter }}"
                    placeholder="Contoh: Imunisasi dasar lengkap, pernah kejang demam usia 1 tahun, asma ringan"
                    aria-describedby="riwayat_medis-hint @error('riwayat_medis') riwayat_medis-error @enderror"
                    @error('riwayat_medis') aria-invalid="true" @enderror
                    class="{{ $input }} @error('riwayat_medis') border-[#C2371A] bg-[#FFF1EC] @enderror"></textarea>
                <span id="riwayat_medis-hint" class="text-xs text-muted">Riwayat penyakit, imunisasi, obat rutin, atau kondisi medis yang perlu diketahui pengasuh.</span>
                @error('riwayat_medis')
                    <span id="riwayat_medis-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid content-start gap-1.5">
                <label for="alergi" class="text-sm font-semibold">
                    Alergi <span class="font-normal text-muted">(opsional)</span>
                </label>
                <textarea id="alergi" wire:model="alergi" rows="3" maxlength="{{ $maksKarakter }}"
                    placeholder="Contoh: Alergi susu sapi, telur, kacang tanah, atau debu"
                    aria-describedby="alergi-hint @error('alergi') alergi-error @enderror"
                    @error('alergi') aria-invalid="true" @enderror
                    class="{{ $input }} @error('alergi') border-[#C2371A] bg-[#FFF1EC] @enderror"></textarea>
                <span id="alergi-hint" class="text-xs text-muted">Sebutkan pemicu alergi makanan, obat, maupun lingkungan.</span>
                @error('alergi')
                    <span id="alergi-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid content-start gap-1.5">
                <label for="pantangan_makanan" class="text-sm font-semibold">
                    Pantangan makanan <span class="font-normal text-muted">(opsional)</span>
                </label>
                <textarea id="pantangan_makanan" wire:model="pantangan_makanan" rows="3" maxlength="{{ $maksKarakter }}"
                    placeholder="Contoh: Susu sapi, keju, mayones, atau makanan pedas"
                    aria-describedby="pantangan_makanan-hint @error('pantangan_makanan') pantangan_makanan-error @enderror"
                    @error('pantangan_makanan') aria-invalid="true" @enderror
                    class="{{ $input }} @error('pantangan_makanan') border-[#C2371A] bg-[#FFF1EC] @enderror"></textarea>
                <span id="pantangan_makanan-hint" class="text-xs text-muted">Makanan atau minuman yang tidak boleh diberikan kepada anak.</span>
                @error('pantangan_makanan')
                    <span id="pantangan_makanan-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid content-start gap-1.5">
                <label for="catatan" class="text-sm font-semibold">
                    Catatan lain <span class="font-normal text-muted">(opsional)</span>
                </label>
                <textarea id="catatan" wire:model="catatan" rows="3" maxlength="{{ $maksKarakter }}"
                    placeholder="Contoh: Inhaler disimpan di tas anak, hubungi orang tua jika suhu di atas 38°C"
                    aria-describedby="catatan-hint @error('catatan') catatan-error @enderror"
                    @error('catatan') aria-invalid="true" @enderror
                    class="{{ $input }} @error('catatan') border-[#C2371A] bg-[#FFF1EC] @enderror"></textarea>
                <span id="catatan-hint" class="text-xs text-muted">Instruksi penanganan khusus atau informasi tambahan untuk pengasuh.</span>
                @error('catatan')
                    <span id="catatan-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="grid gap-1.5">
            <label for="tidak_ada_kondisi_khusus"
                class="group flex min-h-11 cursor-pointer items-start gap-3 rounded-ta border-[1.5px] border-ink bg-paper px-4 py-3 transition hover:bg-cream has-[:checked]:bg-yellow @error('tidak_ada_kondisi_khusus') border-[#C2371A] bg-[#FFF1EC] @enderror">
                <input id="tidak_ada_kondisi_khusus" type="checkbox" wire:model="tidak_ada_kondisi_khusus"
                    aria-describedby="tidak_ada_kondisi_khusus-hint @error('tidak_ada_kondisi_khusus') tidak_ada_kondisi_khusus-error @enderror"
                    @error('tidak_ada_kondisi_khusus') aria-invalid="true" @enderror
                    class="mt-0.5 size-4 shrink-0 accent-ink">
                <span class="grid gap-0.5">
                    <span class="text-sm font-semibold">Anak tidak memiliki riwayat medis, alergi, maupun pantangan makanan khusus</span>
                    <span id="tidak_ada_kondisi_khusus-hint" class="text-xs text-muted group-has-[:checked]:text-ink">
                        Centang opsi ini bila keempat kolom di atas memang kosong agar catatan kesehatan tetap tersimpan lengkap.
                    </span>
                </span>
            </label>
            @error('tidak_ada_kondisi_khusus')
                <span id="tidak_ada_kondisi_khusus-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                class="inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5 disabled:translate-y-0 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan catatan kesehatan</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
            <a href="{{ $kembaliUrl }}"
                class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-2.5 text-sm font-semibold transition hover:bg-cream">
                Batal
            </a>
        </div>
    </form>
</div>
