{{-- PBI-12e: isi dialog konfirmasi hapus data anak oleh Admin. --}}
@props(['anak'])

<div class="grid gap-2">
    <p>
        Data anak <b>{{ $anak->nama_lengkap }}</b>
        @if ($anak->orangTua)
            (orang tua: <b>{{ $anak->orangTua->nama }}</b>)
        @endif
        @if ($anak->pendaftaran)
            beserta pendaftaran paket <b>{{ $anak->pendaftaran->paketLayanan?->nama ?? 'terkait' }}</b>
            ({{ $anak->pendaftaran->labelStatus() }})
        @endif
        akan dihapus dari daftar.
    </p>
    <p class="text-muted">
        Tindakan ini digunakan untuk data anak yang salah input atau tidak jadi mendaftar. Orang tua dapat membuat pendaftaran baru bila diperlukan.
    </p>
</div>
