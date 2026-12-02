<div class="grid max-w-2xl gap-5">
    <header>
        <a href="{{ route('admin.jadwal-shift.index', ['tanggal' => $tanggal]) }}" class="text-sm font-semibold underline">Kembali ke kalender</a>
        <h1 class="mt-3 text-3xl font-bold">Ganti pengasuh untuk tanggal ini</h1>
        <p class="mt-1 text-muted">{{ $tgl->locale('id')->translatedFormat('l, j F Y') }} · {{ $jadwal->kelompokUsia->nama }} · {{ substr($jadwal->jam_mulai, 0, 5) }}–{{ substr($jadwal->jam_selesai, 0, 5) }}</p>
    </header>

    <form wire:submit="simpan" class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-4 sm:p-5">
        <div class="rounded-ta bg-cream p-3 text-sm">
            <p>Pengasuh rutin <strong>{{ $jadwal->pengasuh->nama }}</strong></p>
            @if ($pengganti)<p class="mt-1">Pengganti untuk tanggal ini <strong>{{ $pengganti->nama }}</strong></p>@endif
        </div>
        <div class="grid gap-1.5">
            <label for="pengasuh-pengganti" class="text-sm font-semibold">Pilih pengasuh yang tersedia</label>
            <select id="pengasuh-pengganti" wire:model="pengasuhId" required class="min-h-11 w-full rounded-ta border-[1.5px] border-ink bg-paper px-3 text-sm">
                <option value="">Pilih pengasuh pengganti</option>
                @foreach ($pengasuhTersedia as $petugas)
                    <option value="{{ $petugas->id }}">{{ $petugas->nama }}</option>
                @endforeach
            </select>
            @if ($pengasuhTersedia->isEmpty())<p class="text-sm text-muted">Belum ada pengasuh lain yang tersedia pada jam ini.</p>@endif
            @error('pengasuhId') <p role="alert" class="text-sm text-[#B02E12]">{{ $message }}</p> @enderror
        </div>
        <p class="text-sm text-muted">Pergantian akan muncul di Jadwal Saya dan Jadwal Anak pada tanggal ini.</p>
        <div class="flex flex-wrap items-center gap-3">
            @if ($pengasuhTersedia->isNotEmpty())
                <button type="submit" wire:loading.attr="disabled" class="min-h-11 rounded-ta border-[1.5px] border-ink bg-yellow px-4 font-bold">Simpan pengganti</button>
            @endif
            @if ($pengganti)
                <button type="button" wire:click="pakaiPengasuhRutin" wire:loading.attr="disabled" class="min-h-11 rounded-ta border border-ink px-3 text-sm font-semibold">Pakai pengasuh rutin</button>
            @endif
        </div>
    </form>
</div>
