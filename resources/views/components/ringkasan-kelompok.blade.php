{{-- Ringkasan kelompok usia yang dipilih: pengasuh, kegiatan, dan menu yang akan didapat anak. --}}
@php $jam = fn ($x) => substr($x->jam_mulai, 0, 5).'–'.substr($x->jam_selesai, 0, 5); @endphp
@if ($kelompok)
    <section class="overflow-hidden rounded-ta border-[1.5px] border-ink bg-paper" aria-labelledby="judul-ringkasan-kelompok" wire:key="ringkasan-{{ $kelompok->id }}">
        <header class="border-b-[1.5px] border-ink bg-lavender px-4 py-3">
            <h3 id="judul-ringkasan-kelompok" class="font-bold">Yang akan didapat anak di kelompok {{ $kelompok->nama }}</h3>
            <p class="text-xs text-muted">Pengasuh ditentukan oleh Jadwal Shift kelompok ini. Sisa tempat: {{ max(0, $kelompok->kapasitas - $kelompok->anak_count) }} dari {{ $kelompok->kapasitas }}.</p>
        </header>

        <div class="grid gap-0 md:grid-cols-3">
            {{-- Pengasuh per hari --}}
            <div class="border-b border-ink p-4 md:border-b-0 md:border-r">
                <h4 class="mb-2 flex items-center gap-1.5 text-sm font-bold"><x-ikon e="🧑‍🍼" /> Pengasuh</h4>
                @if ($shiftPerHari->isEmpty())
                    <p class="text-sm text-[#B02E12]">Belum ada pengasuh terjadwal untuk kelompok ini.</p>
                    <a href="{{ route('admin.jadwal-shift.buat') }}" class="text-sm font-semibold underline">Atur jadwal shift →</a>
                @else
                    <ul class="grid gap-1 text-sm">
                        @foreach ($shiftPerHari as $hari => $shift)
                            <li class="flex gap-2 {{ $hari === today()->dayOfWeekIso ? 'font-bold' : '' }}">
                                <span class="w-14 shrink-0 text-muted">{{ $hariList[$hari] ?? $hari }}</span>
                                <span>{{ $shift->map(fn ($s) => ($s->pengasuh?->nama ?? '—').' ('.$jam($s).')')->implode(', ') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Kegiatan harian --}}
            <div class="border-b border-ink p-4 md:border-b-0 md:border-r">
                <h4 class="mb-2 flex items-center gap-1.5 text-sm font-bold"><x-ikon e="🧸" /> Kegiatan hari {{ $hariList[today()->dayOfWeekIso] }}</h4>
                @forelse ($kegiatan as $g)
                    <div class="text-sm"><span class="text-muted">{{ $jam($g) }}</span> {{ $g->nama_kegiatan }}</div>
                @empty
                    <p class="text-sm text-muted">Belum ada jadwal kegiatan hari ini.</p>
                @endforelse
            </div>

            {{-- Menu makan --}}
            <div class="p-4">
                <h4 class="mb-2 flex items-center gap-1.5 text-sm font-bold"><x-ikon e="🍽️" /> Menu hari ini</h4>
                @php $label = ['sarapan' => 'Sarapan', 'makan_siang' => 'Makan siang', 'camilan' => 'Camilan']; @endphp
                @if ($menu->isEmpty())
                    <p class="text-sm text-muted">Menu hari ini belum diisi.</p>
                @else
                    @foreach ($label as $kunci => $teks)
                        <div class="text-sm"><span class="text-muted">{{ $teks }}:</span> {{ $menu->get($kunci)?->nama_menu ?? '—' }}</div>
                    @endforeach
                @endif
            </div>
        </div>
    </section>
@endif
