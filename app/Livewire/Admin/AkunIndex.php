<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PBI-02b: Admin melihat daftar akun lengkap dengan pencarian dan filter peran.
 */
#[Title('Daftar Akun Pengguna')]
class AkunIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $peran = '';

    public ?int $hapusId = null;

    public function updated(string $name): void
    {
        if (in_array($name, ['q', 'peran'], true)) {
            $this->resetPage();
        }
    }

    public function setPeran(string $peran): void
    {
        $this->peran = array_key_exists($peran, config('titipanak.roles', [])) ? $peran : '';
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset('q', 'peran');
        $this->resetPage();
    }

    public function konfirmasiHapus(int $id): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        if ($id === auth()->id()) {
            session()->flash('galat', 'Anda tidak dapat menghapus akun yang sedang dipakai.');

            return;
        }

        $this->hapusId = User::whereKey($id)->value('id');
    }

    public function batalHapus(): void
    {
        $this->hapusId = null;
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('kelola akun'), 403);

        $user = $this->hapusId ? User::find($this->hapusId) : null;
        $this->batalHapus();

        if (! $user) {
            session()->flash('sukses', 'Akun sudah tidak ada.');

            return;
        }

        if ($user->is(auth()->user())) {
            session()->flash('galat', 'Anda tidak dapat menghapus akun yang sedang dipakai.');

            return;
        }

        $nama = $user->nama;
        $user->delete();

        session()->flash('sukses', "Akun {$nama} berhasil dihapus.");
    }

    public function render(): View
    {
        $roles = config('titipanak.roles', []);
        $peranValid = array_key_exists($this->peran, $roles) ? $this->peran : '';
        $term = trim($this->q);

        $akun = User::query()
            ->with('roles:id,name')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($sub) => $sub
                    ->where('nama', 'like', $like)
                    ->orWhere('email', 'like', $like));
            })
            ->when($peranValid !== '', fn ($query) => $query->role($peranValid))
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(12);

        return view('livewire.admin.akun-index', [
            'akun' => $akun,
            'total' => User::count(),
            'roles' => $roles,
            'peranAktif' => $peranValid,
            'hapusAkun' => $this->hapusId ? User::find($this->hapusId) : null,
        ]);
    }
}
