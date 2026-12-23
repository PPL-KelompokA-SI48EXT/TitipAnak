<?php

namespace App\Livewire\Admin;

use App\Models\ProfilPengasuh;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PBI-03b: Admin melihat daftar profil pengasuh agar mudah memantau siapa saja yang aktif.
 */
#[Title('Daftar Profil Pengasuh')]
class ProfilPengasuhIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    public ?int $hapusId = null;

    public function updated(string $name): void
    {
        if (in_array($name, ['q', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['aktif', 'nonaktif'], true) ? $status : '';
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset('q', 'status');
        $this->resetPage();
    }

    public function konfirmasiHapus(int $penggunaId): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $this->hapusId = ProfilPengasuh::whereKey($penggunaId)->value('pengguna_id');
    }

    public function batalHapus(): void
    {
        $this->hapusId = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $profil = $this->hapusId ? ProfilPengasuh::find($this->hapusId) : null;
        $this->batalHapus();

        if (! $profil) {
            session()->flash('sukses', 'Profil pengasuh sudah tidak ada.');

            return;
        }

        $nama = $profil->nama_lengkap;
        $profil->delete();

        session()->flash('sukses', "Profil pengasuh {$nama} berhasil dihapus.");
    }

    public function render(): View
    {
        $statusValid = in_array($this->status, ['aktif', 'nonaktif'], true) ? $this->status : '';
        $term = trim($this->q);

        $profil = ProfilPengasuh::query()
            ->with('pengguna:id,nama,email,aktif')
            ->whereHas('pengguna')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($sub) => $sub
                    ->where('nama_lengkap', 'like', $like)
                    ->orWhere('no_hp', 'like', $like)
                    ->orWhereHas('pengguna', fn ($u) => $u->where('email', 'like', $like)));
            })
            ->when($statusValid !== '', fn ($query) => $query->whereHas(
                'pengguna',
                fn ($u) => $u->where('aktif', $statusValid === 'aktif')
            ))
            ->orderBy('nama_lengkap')
            ->paginate(12);

        $total = ProfilPengasuh::whereHas('pengguna')->count();
        $totalAktif = ProfilPengasuh::whereHas('pengguna', fn ($u) => $u->where('aktif', true))->count();

        return view('livewire.admin.profil-pengasuh-index', [
            'profil' => $profil,
            'total' => $total,
            'totalAktif' => $totalAktif,
            'statusAktif' => $statusValid,
            'hapusProfil' => $this->hapusId ? ProfilPengasuh::with('pengguna:id,email')->find($this->hapusId) : null,
        ]);
    }
}
