@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow';
    $sedangVerifikasi = $anak->pendaftaran?->status === 'menunggu_verifikasi';
@endphp

<div class="grid gap-6">
    <div class="grid gap-3">
        <a href="{{ $kembaliUrl }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline">
            ← {{ $kembaliLabel }}
        </a>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold leading-tight">Ubah Data Anak</h1>
                <p class="text-muted">
                    Perbarui identitas anak dan tetapkan kelompok usia
                    @if ($anak->orangTua)
                        · Orang tua: {{ $anak->orangTua->nama }}
                    @endif
                </p>
            </div>
            <x-anak.status-badge :status="$anak->status" class="text-sm" />
        </div>
    </div>

    @if ($sedangVerifikasi)
        <div role="note" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-blue px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="ℹ️" /></span>
            <span>
                <b>Sedang dalam tahap verifikasi.</b> Anda dapat memperbaiki data anak dan menetapkan kelompok usia terlebih dahulu,
                lalu melanjutkan persetujuan di halaman Periksa Pendaftaran.
            </span>
        </div>
    @elseif ($anak->pendaftaran?->status === 'draft')
        <div role="note" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-3 text-sm">
            <span aria-hidden="true"><x-ikon e="⏳" /></span>
            <span>
                <b>Pendaftaran masih Draft.</b> Status anak akan menjadi Aktif setelah seluruh kelengkapan terpenuhi dan pendaftaran disetujui.
            </span>
        </div>
    @endif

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
                <input id="tanggal_lahir" type="date" wire:model.live="tanggal_lahir" max="{{ today()->toDateString() }}"
                    aria-describedby="tanggal_lahir-hint @error('tanggal_lahir') tanggal_lahir-error @enderror"
                    @error('tanggal_lahir') aria-invalid="true" @enderror
                    class="{{ $input }} @error('tanggal_lahir') border-[#C2371A] bg-[#FFF1EC] @enderror">
                <span id="tanggal_lahir-hint" class="text-xs text-muted">
                    @if ($usiaLabel)
                        Usia saat ini: {{ $usiaLabel }}.
                    @else
                        Digunakan sebagai acuan penetapan kelompok usia.
                    @endif
                </span>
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

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <label for="kelompok_usia_id" class="text-sm font-semibold">
                    Kelompok usia
                    @unless ($kelompokWajib)
                        <span class="font-normal text-muted">(opsional sebelum aktif)</span>
                    @endunless
                </label>
                <select id="kelompok_usia_id" wire:model="kelompok_usia_id"
                    aria-describedby="kelompok_usia_id-hint @error('kelompok_usia_id') kelompok_usia_id-error @enderror"
                    @error('kelompok_usia_id') aria-invalid="true" @enderror
                    class="{{ $input }} @error('kelompok_usia_id') border-[#C2371A] bg-[#FFF1EC] @enderror">
                    <option value="">{{ $kelompokWajib ? 'Pilih kelompok usia' : 'Belum ditetapkan' }}</option>
                    @foreach ($kelompokUsia as $kelompok)
                        @php
                            $anakAktifDiKelompokIni = $anak->status === 'aktif' && $anak->kelompok_usia_id === $kelompok->id;
                            $terisiLain = $kelompok->anak_count - ($anakAktifDiKelompokIni ? 1 : 0);
                            $penuh = $terisiLain >= $kelompok->kapasitas && $anak->kelompok_usia_id !== $kelompok->id;
                            $sesuaiUsia = $saranKelompok && $kelompok->id === $saranKelompok->id;
                        @endphp
                        <option value="{{ $kelompok->id }}" wire:key="kelompok-{{ $kelompok->id }}" @disabled($penuh)>
                            {{ $kelompok->nama }} · {{ $kelompok->usia_min_bulan }}–{{ $kelompok->usia_maks_bulan }} bulan · {{ $kelompok->anak_count }}/{{ $kelompok->kapasitas }} anak{{ $penuh ? ' (penuh)' : '' }}{{ $sesuaiUsia ? ' (sesuai usia)' : '' }}
                        </option>
                    @endforeach
                </select>
                <span id="kelompok_usia_id-hint" class="text-xs text-muted">
                    @if ($saranKelompok)
                        Saran sesuai usia: {{ $saranKelompok->nama }}.
                    @endif
                    Angka menunjukkan jumlah anak aktif dari kapasitas kelompok.
                </span>
                @error('kelompok_usia_id')
                    <span id="kelompok_usia_id-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                @enderror
            </div>

            @if ($bisaUbahStatus)
                <fieldset class="grid content-start gap-2">
                    <legend class="text-sm font-semibold">Status anak</legend>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($statusList as $kode => $label)
                            <label wire:key="status-{{ $kode }}"
                                class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 transition hover:bg-cream has-[:checked]:bg-yellow">
                                <input type="radio" wire:model.live="status" value="{{ $kode }}" class="accent-ink">
                                <span class="text-sm font-semibold">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <span class="text-xs text-muted">Anak berstatus Aktif wajib memiliki kelompok usia.</span>
                    @error('status')
                        <span id="status-error" class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                    @enderror
                </fieldset>
            @else
                <div class="grid content-start gap-1.5">
                    <span class="text-sm font-semibold">Status anak</span>
                    <div class="flex min-h-11 items-center gap-2.5 rounded-ta border-[1.5px] border-ink bg-cream px-3.5 py-2.5">
                        <x-anak.status-badge :status="$anak->status" />
                        <span class="text-xs text-muted">Berubah menjadi Aktif saat pendaftaran disetujui.</span>
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                class="inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold transition hover:-translate-y-0.5 disabled:translate-y-0 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan perubahan</span>
                <span wire:loading wire:target="simpan">Menyimpan…</span>
            </button>
            <a href="{{ $kembaliUrl }}"
                class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-2.5 text-sm font-semibold transition hover:bg-cream">
                Batal
            </a>
        </div>
    </form>
</div>
