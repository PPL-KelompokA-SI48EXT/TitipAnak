@php
    // Alert per status, mengikuti komponen "Banner & alert" di frontend guideline.
    $alert = [
        'draft' => ['bg-blue', 'ℹ️', 'Masih Draft.', 'Lengkapi data anak, catatan kesehatan, dan penjemput terdaftar agar pendaftaran bisa diperiksa Admin.'],
        'menunggu_verifikasi' => ['bg-yellow', '⏳', 'Menunggu.', 'Pendaftaran Anda sedang diverifikasi Admin.'],
        'disetujui' => ['bg-mint', '✅', 'Disetujui.', 'Pendaftaran Anda sudah diterima Admin.'],
        'ditolak' => ['bg-coral', '⚠️', 'Ditolak.', 'Pendaftaran Anda tidak disetujui Admin.'],
    ][$pendaftaran->status] ?? null;

    $tanggal = fn ($waktu) => $waktu?->translatedFormat('d M Y, H:i') ?? '—';
@endphp

<div class="grid gap-6">
    <div class="grid gap-3">
        <a href="{{ route('orang-tua.pendaftaran.index') }}"
            class="w-fit text-sm font-semibold text-ink underline-offset-4 hover:underline">
            ← Kembali ke Pendaftaran Saya
        </a>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold leading-tight">Status Pendaftaran</h1>
                <p class="text-muted">Lihat sudah sampai tahap mana pendaftaran Anda.</p>
            </div>
            <x-pendaftaran.status-badge :status="$pendaftaran->status" class="text-sm" />
        </div>
    </div>

    @if (session('sukses'))
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink bg-mint px-4 py-3 text-sm">
            <x-ikon e="✅" />
            <span><b>Berhasil.</b> {{ session('sukses') }}</span>
        </div>
    @endif

    @if ($alert)
        <div role="status" class="flex gap-3 rounded-ta border-[1.5px] border-ink px-4 py-3 text-sm {{ $alert[0] }}">
            <x-ikon :e="$alert[1]" />
            <div class="grid gap-1">
                <span><b>{{ $alert[2] }}</b> {{ $alert[3] }}</span>
                @if ($pendaftaran->status === 'ditolak' && $pendaftaran->catatan_penolakan)
                    <span><b>Alasan:</b> {{ $pendaftaran->catatan_penolakan }}</span>
                @endif
            </div>
        </div>
    @endif

    <section aria-labelledby="tahapan-heading" class="grid gap-5 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <h2 id="tahapan-heading" class="text-xl font-bold">Tahapan</h2>
        <x-pendaftaran.tahapan :pendaftaran="$pendaftaran" />
    </section>

    @if ($tagihanAktif && auth()->user()?->can('bayar tagihan'))
        <section aria-labelledby="pembayaran-heading" class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-cream p-6 sm:flex sm:items-center sm:justify-between">
            <div class="grid gap-1">
                <h2 id="pembayaran-heading" class="text-xl font-bold">Pembayaran Pendaftaran</h2>
                <p class="text-sm text-muted">
                    Tagihan <b>{{ $tagihanAktif->nomor_tagihan }}</b> sebesar <b>Rp {{ number_format((float) $tagihanAktif->jumlah, 0, ',', '.') }}</b> sudah terbit otomatis.
                    Transfer ke <b>{{ $rekening['bank'] }} {{ $rekening['nomor'] }}</b> (a.n. {{ $rekening['atas_nama'] }}), lalu unggah bukti transfer agar Admin dapat langsung memverifikasi pendaftaran dan pembayaran Anda sekaligus.
                </p>
            </div>
            <a href="{{ route('orang-tua.tagihan.index') }}"
                class="inline-flex min-h-11 w-fit shrink-0 items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold text-ink transition hover:-translate-y-0.5">
                Bayar tagihan sekarang →
            </a>
        </section>
    @endif

    @if ($kelengkapan)
        {{-- PBI-11d: syarat agar Draft otomatis menjadi Menunggu Verifikasi. --}}
        @php
            $petunjuk = [
                'anak' => 'Nama, tanggal lahir, dan jenis kelamin anak.',
                'kesehatan' => 'Riwayat medis, alergi, dan pantangan makanan anak.',
                'penjemput' => 'Minimal satu orang yang boleh menjemput anak.',
            ];
            $jumlahLengkap = collect($kelengkapan)->where('lengkap', true)->count();
        @endphp
        <section aria-labelledby="kelengkapan-heading" class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-6">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="grid gap-0.5">
                    <h2 id="kelengkapan-heading" class="text-xl font-bold">Kelengkapan data</h2>
                    <p class="text-sm text-muted">Setelah ketiganya lengkap, status otomatis berubah menjadi Menunggu Verifikasi dan pendaftaran diteruskan ke Admin.</p>
                </div>
                <span class="text-sm font-semibold">{{ $jumlahLengkap }} dari {{ count($kelengkapan) }} lengkap</span>
            </div>

            <ul class="grid gap-2">
                @foreach ($kelengkapan as $kunci => $syarat)
                    {{-- Mobile: ikon | teks | badge, tombol turun ke baris sendiri. Layar >= sm: satu baris. --}}
                    <li wire:key="kelengkapan-{{ $kunci }}"
                        class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 rounded-ta border border-ink bg-paper px-4 py-3 sm:flex">
                        <span aria-hidden="true" @class([
                            'grid size-8 flex-none place-items-center rounded-full border-[1.5px] border-ink text-sm font-bold',
                            'bg-mint' => $syarat['lengkap'],
                            'border-dashed bg-paper text-muted' => ! $syarat['lengkap'],
                        ])>{{ $syarat['lengkap'] ? '✓' : '!' }}</span>

                        <div class="grid min-w-0 flex-1 gap-0.5">
                            <p class="font-semibold">{{ $syarat['label'] }}</p>
                            <p class="text-xs text-muted">{{ $petunjuk[$kunci] }}</p>
                        </div>

                        @if (! $syarat['lengkap'] && $kunci === 'anak' && auth()->user()->can('kelola data anak'))
                            <a href="{{ route('orang-tua.anak.buat', $pendaftaran) }}"
                                class="col-span-3 row-start-2 inline-flex min-h-11 w-fit items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream sm:shrink-0">
                                Tambah data anak
                            </a>
                        @elseif (! $syarat['lengkap'] && $kunci === 'kesehatan' && $pendaftaran->anak && auth()->user()->can('kelola data anak'))
                            <a href="{{ route('orang-tua.catatan-kesehatan.buat', ['anak' => $pendaftaran->anak, 'dari' => 'pendaftaran']) }}"
                                class="col-span-3 row-start-2 inline-flex min-h-11 w-fit items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream sm:shrink-0">
                                Isi catatan kesehatan
                            </a>
                        @elseif ($syarat['lengkap'] && $kunci === 'kesehatan' && $pendaftaran->anak && auth()->user()->can('kelola data anak'))
                            <a href="{{ route('orang-tua.catatan-kesehatan.detail', ['anak' => $pendaftaran->anak, 'dari' => 'pendaftaran']) }}"
                                class="col-span-3 row-start-2 inline-flex min-h-11 w-fit items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream sm:shrink-0">
                                Lihat catatan kesehatan
                            </a>
                        @elseif (! $syarat['lengkap'] && $kunci === 'penjemput' && $pendaftaran->anak && auth()->user()->can('kelola penjemput'))
                            <button type="button" wire:click="bukaModalPenjemput" wire:loading.attr="disabled"
                                class="col-span-3 row-start-2 inline-flex min-h-11 w-fit items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream sm:shrink-0">
                                Tambah penjemput
                            </button>
                        @endif

                        <span @class([
                            'inline-flex w-fit flex-none items-center whitespace-nowrap rounded-full border border-ink px-3 py-1 text-xs font-semibold sm:order-last',
                            'bg-mint' => $syarat['lengkap'],
                            'bg-paper' => ! $syarat['lengkap'],
                        ])>{{ $syarat['lengkap'] ? 'Lengkap' : 'Belum diisi' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="rincian-heading" class="grid gap-4 rounded-ta border-[1.5px] border-ink bg-paper p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="rincian-heading" class="text-xl font-bold">Rincian</h2>
            @if ($pendaftaran->anak && auth()->user()?->can('kelola data anak'))
                <div class="flex flex-wrap gap-2">
                    @if ($pendaftaran->anak->catatanKesehatan)
                        <a href="{{ route('orang-tua.catatan-kesehatan.detail', ['anak' => $pendaftaran->anak, 'dari' => 'pendaftaran']) }}"
                            class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                            Lihat catatan kesehatan
                        </a>
                    @endif
                    <a href="{{ route('orang-tua.anak.detail', $pendaftaran->anak) }}"
                        class="inline-flex min-h-11 items-center rounded-ta border-[1.5px] border-ink bg-paper px-4 py-2 text-sm font-semibold transition hover:bg-cream">
                        Lihat detail anak
                    </a>
                </div>
            @endif
        </div>

        <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            <div class="grid gap-0.5">
                <dt class="text-muted">Paket layanan</dt>
                <dd class="font-semibold">{{ $pendaftaran->paketLayanan->nama }} · Rp {{ number_format($pendaftaran->paketLayanan->harga, 0, ',', '.') }}</dd>
            </div>
            <div class="grid gap-0.5">
                <dt class="text-muted">Nama anak</dt>
                <dd class="font-semibold">{{ $pendaftaran->anak?->nama_lengkap ?? 'Belum diisi' }}</dd>
            </div>
            @if ($pendaftaran->anak)
                <div class="grid gap-0.5">
                    <dt class="text-muted">Tanggal lahir</dt>
                    <dd class="font-semibold">{{ $pendaftaran->anak->tanggal_lahir?->translatedFormat('d M Y') ?? '—' }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Jenis kelamin</dt>
                    <dd class="font-semibold">{{ $pendaftaran->anak->labelJenisKelamin() }}</dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-muted">Kelompok usia</dt>
                    <dd class="font-semibold">{{ $pendaftaran->anak->kelompokUsia?->nama ?? 'Belum ditetapkan' }}</dd>
                </div>
            @endif
            <div class="grid gap-0.5">
                <dt class="text-muted">Dibuat</dt>
                <dd class="font-semibold">{{ $tanggal($pendaftaran->created_at) }}</dd>
            </div>
            <div class="grid gap-0.5">
                <dt class="text-muted">Diajukan</dt>
                <dd class="font-semibold">{{ $tanggal($pendaftaran->diajukan_pada) }}</dd>
            </div>
            <div class="grid gap-0.5">
                <dt class="text-muted">Diverifikasi</dt>
                <dd class="font-semibold">{{ $tanggal($pendaftaran->diverifikasi_pada) }}</dd>
            </div>
        </dl>
    </section>

    @if ($pendaftaran->bisaDihapus())
        {{-- PBI-11c: orang tua boleh membatalkan pendaftaran selama masih Draft. --}}
        <section aria-labelledby="batal-heading"
            class="grid gap-3 rounded-ta border-[1.5px] border-ink bg-paper p-6 sm:flex sm:items-center sm:justify-between">
            <div class="grid gap-0.5">
                <h2 id="batal-heading" class="text-xl font-bold">Batal mendaftar?</h2>
                <p class="text-sm text-muted">Pendaftaran yang masih Draft bisa dihapus. Setelah diajukan, pendaftaran tidak bisa dihapus lagi.</p>
            </div>
            <button type="button" wire:click="konfirmasiHapus"
                class="inline-flex min-h-11 w-fit shrink-0 items-center whitespace-nowrap rounded-ta border-[1.5px] border-ink bg-coral px-4 py-2 text-sm font-semibold transition hover:-translate-y-0.5">
                Hapus pendaftaran
            </button>
        </section>
    @endif

    @if ($konfirmasiHapusTerbuka && $pendaftaran->bisaDihapus())
        <x-konfirmasi-hapus judul="Hapus pendaftaran?" tombol="Ya, hapus">
            <x-pendaftaran.pesan-hapus :pendaftaran="$pendaftaran" />
        </x-konfirmasi-hapus>
    @endif

    @if ($modalPenjemputTerbuka && $pendaftaran->anak)
        <div
            x-data="{
                focusables() {
                    return [...$refs.dialog.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\"-1\"])')];
                },
                focusFirst() {
                    this.focusables()[0]?.focus();
                },
                trapFocus(event) {
                    if (event.key !== 'Tab') return;
                    const elements = this.focusables();
                    if (! elements.length) return;
                    const first = elements[0];
                    const last = elements[elements.length - 1];
                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (! event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                },
            }"
            x-init="$nextTick(() => focusFirst())"
            x-on:keydown="trapFocus($event)"
            class="fixed inset-0 z-50 flex min-h-full items-center justify-center overflow-y-auto bg-ink/60 p-4"
            wire:key="modal-penjemput-pendaftaran"
            wire:keydown.escape="tutupModalPenjemput"
        >
            <dialog
                x-ref="dialog"
                open
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-penjemput-heading"
                class="relative m-0 mx-auto my-auto w-full max-w-lg rounded-ta border-[1.5px] border-ink bg-paper p-0 text-ink shadow-xl"
            >
                <form wire:submit="simpanPenjemput" class="grid gap-5 p-6">
                    <div>
                        <h2 id="modal-penjemput-heading" class="text-xl font-bold text-ink">Tambah penjemput</h2>
                        <p class="mt-1 text-sm text-muted">Penjemput terdaftar untuk anak: <b class="text-ink">{{ $pendaftaran->anak->nama_lengkap }}</b>.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <label for="penjemput_nama_lengkap" class="text-sm font-semibold text-ink">Nama lengkap</label>
                            <input id="penjemput_nama_lengkap" type="text" wire:model="penjemput_nama_lengkap" maxlength="100" class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-ink focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow" autocomplete="name">
                            @error('penjemput_nama_lengkap') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid gap-1.5">
                            <label for="penjemput_hubungan" class="text-sm font-semibold text-ink">Hubungan dengan anak</label>
                            <input id="penjemput_hubungan" type="text" wire:model="penjemput_hubungan" maxlength="50" class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-ink focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow" placeholder="Contoh: Kakek">
                            @error('penjemput_hubungan') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <label for="penjemput_no_hp" class="text-sm font-semibold text-ink">Nomor HP</label>
                            <input id="penjemput_no_hp" type="tel" wire:model="penjemput_no_hp" maxlength="20" class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-ink focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow" autocomplete="tel">
                            @error('penjemput_no_hp') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid gap-1.5">
                            <label for="penjemput_foto_identitas" class="text-sm font-semibold text-ink">Foto identitas</label>
                            <input id="penjemput_foto_identitas" type="file" wire:model="penjemput_foto_identitas" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-sm text-ink file:mr-3 file:rounded file:border-0 file:bg-yellow file:px-3 file:py-1.5 file:font-semibold">
                            <span class="text-xs text-muted">JPG atau PNG, maksimal 2 MB.</span>
                            @error('penjemput_foto_identitas') <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-3 pt-2">
                        <button type="button" wire:click="tutupModalPenjemput" class="inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-paper px-5 py-2.5 text-sm font-semibold text-ink transition-transform hover:-translate-y-0.5 hover:bg-cream focus-visible:outline-3 focus-visible:outline-yellow active:translate-y-0">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanPenjemput" class="inline-flex min-h-11 items-center justify-center rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-2.5 text-sm font-semibold text-ink transition-transform hover:-translate-y-0.5 focus-visible:outline-3 focus-visible:outline-yellow active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="simpanPenjemput">Simpan penjemput</span>
                            <span wire:loading wire:target="simpanPenjemput">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </dialog>
        </div>
    @endif
</div>
