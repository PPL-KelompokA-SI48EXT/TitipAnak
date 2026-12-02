@php
    $input = 'w-full rounded-ta border-[1.5px] border-ink bg-paper px-3 py-2 text-sm';
@endphp

<div class="grid max-w-3xl gap-5">
    <header>
        <h1 class="text-4xl font-bold leading-tight">{{ $laporan ? 'Kirim perkembangan' : 'Kirim Kabar Anak' }}</h1>
        @if ($anakTerpilih)
            <p class="mt-1 text-muted">Untuk orang tua {{ $anakTerpilih->nama_lengkap }}</p>
        @endif
        @if ($laporan)
            <p class="mt-2 font-semibold">{{ $laporan->judul }} · {{ $laporan->waktu_kejadian->format('d/m H:i') }}</p>
        @endif
    </header>

    @if (session('sukses'))
        <p role="status" class="rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 font-semibold">{{ session('sukses') }}</p>
    @endif

    @if ($daftarAnak->isEmpty())
        <p class="rounded-ta border-[1.5px] border-ink bg-paper p-4">Belum ada anak dalam tanggung jawab Anda hari ini.</p>
    @else
        <form wire:submit="kirim" class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-4 sm:p-5">
            @if (! $laporan)
            <div class="grid gap-4 {{ $anakTerpilih ? '' : 'sm:grid-cols-2' }}">
                @if (! $anakTerpilih)
                <div class="grid gap-1">
                    <label for="kabar-anak" class="text-sm font-semibold">Anak</label>
                    <select id="kabar-anak" wire:model="anakId" class="{{ $input }}" required>
                        <option value="">Pilih anak</option>
                        @foreach ($daftarAnak as $anak)
                            <option value="{{ $anak->id }}">{{ $anak->nama_lengkap }}</option>
                        @endforeach
                    </select>
                    @error('anakId') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
                </div>
                @endif
                <div class="grid gap-1">
                    <label for="kabar-jenis" class="text-sm font-semibold">Jenis kabar</label>
                    <select id="kabar-jenis" wire:model.live="jenis" class="{{ $input }}">
                        <option value="aktivitas">Aktivitas</option>
                        @if ($bolehLaporInsiden)
                            <option value="insiden">Insiden</option>
                        @endif
                    </select>
                    @error('jenis') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
                </div>
            </div>
            @endif

            @if ($jenis === 'aktivitas')
                <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih aktivitas cepat">
                    @foreach ($aktivitasCepat as $aktivitas)
                        <button type="button" wire:click="pilihAktivitas('{{ $aktivitas }}')" aria-pressed="{{ $judul === $aktivitas ? 'true' : 'false' }}"
                            class="min-h-11 rounded-full border border-ink px-3 text-sm font-semibold {{ $judul === $aktivitas ? 'bg-mint' : 'bg-cream' }}">
                            {{ $aktivitas }}
                        </button>
                    @endforeach
                </div>
            @endif
            <div class="grid gap-1">
                <label for="kabar-judul" class="text-sm font-semibold">{{ $laporan ? 'Ringkasan perkembangan' : ($jenis === 'insiden' ? 'Apa yang terjadi?' : 'Apa yang sedang dilakukan?') }}</label>
                <input id="kabar-judul" wire:model="judul" class="{{ $input }}" maxlength="150" required
                    placeholder="{{ $jenis === 'insiden' ? 'Contoh: Terjatuh saat bermain' : 'Contoh: Sedang bermain balok' }}">
                @error('judul') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
            </div>

            @if ($jenis === 'insiden')
                <div class="grid gap-1">
                    <label for="kabar-kondisi" class="text-sm font-semibold">Bagaimana kondisi anak saat terakhir diperiksa?</label>
                    <textarea id="kabar-kondisi" wire:model="kondisi" rows="2" maxlength="1000" class="{{ $input }}" required></textarea>
                    @error('kondisi') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-1">
                    <label for="kabar-jam" class="text-sm font-semibold">{{ $laporan ? 'Jam pemeriksaan (opsional)' : 'Jam kejadian (opsional)' }}</label>
                    <input id="kabar-jam" type="time" wire:model="jamKejadian" class="{{ $input }}">
                    <p class="text-xs text-muted">Jika dikosongkan, jam pengiriman akan digunakan.</p>
                    @error('jamKejadian') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="grid gap-1">
                <label for="kabar-catatan" class="text-sm font-semibold">{{ $laporan ? 'Catatan perkembangan (opsional)' : ($jenis === 'insiden' ? 'Kronologi kejadian' : 'Catatan (opsional)') }}</label>
                <textarea id="kabar-catatan" wire:model="catatan" rows="3" maxlength="3000" class="{{ $input }}" @required($jenis === 'insiden' && ! $laporan)></textarea>
                @error('catatan') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
            </div>

            @if ($jenis === 'insiden')
                <div class="grid gap-1">
                    <label for="kabar-tindakan" class="text-sm font-semibold">{{ $laporan ? 'Tindakan lanjutan (opsional)' : 'Tindakan penanganan' }}</label>
                    <textarea id="kabar-tindakan" wire:model="tindakan" rows="3" maxlength="2000" class="{{ $input }}" @required(! $laporan)></textarea>
                    @error('tindakan') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="grid gap-1">
                <label for="kabar-foto" class="text-sm font-semibold">Foto (opsional)</label>
                <input id="kabar-foto" type="file" wire:model="foto" accept="image/jpeg,image/png,image/webp" class="{{ $input }}">
                <p class="text-xs text-muted">JPG, PNG, atau WebP, maksimal 5 MB.</p>
                <p wire:loading wire:target="foto" role="status" class="text-sm">Mengunggah foto…</p>
                @error('foto') <p class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" wire:loading.attr="disabled" wire:target="foto,kirim"
                    class="min-h-11 rounded-ta border-[1.5px] border-ink bg-yellow px-4 py-2 font-bold disabled:opacity-50">
                    Kirim ke Orang Tua
                </button>
                @if ($dari || $laporan)
                    <a href="{{ $tautanKembali }}" class="px-3 py-2 text-sm font-semibold underline">Kembali</a>
                @endif
            </div>
        </form>
    @endif
</div>
