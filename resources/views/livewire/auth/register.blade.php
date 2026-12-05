<div class="mx-auto w-full max-w-xl">
    {{-- Banner info peran Orang Tua --}}
    <div class="mb-4 flex items-center gap-3 rounded-ta border-[1.5px] border-ink bg-mint p-3.5 text-xs text-ink font-medium">
        <span class="grid size-7 shrink-0 place-items-center rounded-full border border-ink bg-paper font-bold" aria-hidden="true">
            <x-ikon e="👨‍👩‍👧" />
        </span>
        <span><b>Pendaftaran Orang Tua.</b> Buat akun dan lengkapi profil Anda agar daycare dapat menghubungi Anda dengan mudah.</span>
    </div>

    {{-- Kartu Form Registrasi --}}
    <div class="rounded-ta border-[1.5px] border-ink bg-paper p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight">Daftar Akun Baru</h1>
            <p class="mt-1 text-sm text-muted">Isi data akun dan profil Orang Tua di bawah ini.</p>
        </div>

        <form wire:submit="register" class="grid gap-6">
            {{-- Bagian 1: Profil Orang Tua --}}
            <div class="grid gap-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Profil Orang Tua</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    {{-- Nama Lengkap --}}
                    <div class="grid gap-1.5 @error('nama') field--error @enderror">
                        <label for="nama" class="text-sm font-semibold">Nama Lengkap</label>
                        <input
                            id="nama"
                            type="text"
                            wire:model="nama"
                            placeholder="Contoh: Budi Santoso"
                            maxlength="100"
                            autocomplete="name"
                            required
                            autofocus
                            class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow @error('nama') border-[#C2371A] bg-[#FFF1EC] @enderror"
                        />
                        @error('nama')
                            <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- No. HP --}}
                    <div class="grid gap-1.5 @error('no_hp') field--error @enderror">
                        <label for="no_hp" class="text-sm font-semibold">No. HP</label>
                        <input
                            id="no_hp"
                            type="tel"
                            wire:model="no_hp"
                            placeholder="Contoh: 081310000001"
                            maxlength="20"
                            autocomplete="tel"
                            required
                            class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow @error('no_hp') border-[#C2371A] bg-[#FFF1EC] @enderror"
                        />
                        @error('no_hp')
                            <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    {{-- Pekerjaan --}}
                    <div class="grid gap-1.5 @error('pekerjaan') field--error @enderror">
                        <label for="pekerjaan" class="text-sm font-semibold">Pekerjaan</label>
                        <input
                            id="pekerjaan"
                            type="text"
                            wire:model="pekerjaan"
                            placeholder="Contoh: Karyawan Swasta"
                            maxlength="100"
                            required
                            class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow @error('pekerjaan') border-[#C2371A] bg-[#FFF1EC] @enderror"
                        />
                        @error('pekerjaan')
                            <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Kontak Darurat --}}
                    <div class="grid gap-1.5 @error('kontak_darurat') field--error @enderror">
                        <label for="kontak_darurat" class="text-sm font-semibold">Kontak Darurat</label>
                        <input
                            id="kontak_darurat"
                            type="text"
                            wire:model="kontak_darurat"
                            placeholder="Contoh: Rina - 081399990001"
                            maxlength="100"
                            required
                            class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow @error('kontak_darurat') border-[#C2371A] bg-[#FFF1EC] @enderror"
                        />
                        @error('kontak_darurat')
                            <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                {{-- Alamat --}}
                <div class="grid gap-1.5 @error('alamat') field--error @enderror">
                    <label for="alamat" class="text-sm font-semibold">Alamat Lengkap</label>
                    <textarea
                        id="alamat"
                        wire:model="alamat"
                        rows="2"
                        maxlength="500"
                        placeholder="Contoh: Jl. Dago No. 101, Bandung"
                        required
                        class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow @error('alamat') border-[#C2371A] bg-[#FFF1EC] @enderror"
                    ></textarea>
                    @error('alamat')
                        <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            {{-- Bagian 2: Informasi Login --}}
            <div class="grid gap-4 border-t-[1.5px] border-ink/20 pt-5">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Informasi Login</p>

                {{-- Email --}}
                <div class="grid gap-1.5 @error('email') field--error @enderror">
                    <label for="email" class="text-sm font-semibold">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        wire:model="email"
                        placeholder="nama@email.com"
                        maxlength="150"
                        autocomplete="email"
                        required
                        class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow @error('email') border-[#C2371A] bg-[#FFF1EC] @enderror"
                    />
                    @error('email')
                        <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    {{-- Kata Sandi --}}
                    <div class="grid gap-1.5 @error('password') field--error @enderror" x-data="{ showPass: false }">
                        <label for="password" class="text-sm font-semibold">Kata Sandi</label>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPass ? 'text' : 'password'"
                                wire:model="password"
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password"
                                required
                                class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 pr-11 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow @error('password') border-[#C2371A] bg-[#FFF1EC] @enderror"
                            />
                            <button
                                type="button"
                                @click="showPass = !showPass"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-sm text-muted hover:text-ink focus-visible:outline-none"
                                :aria-label="showPass ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            >
                                <span x-text="showPass ? '🙈' : '👁️'">👁️</span>
                            </button>
                        </div>
                        <span class="text-xs text-muted">Minimal 8 karakter.</span>
                        @error('password')
                            <span class="text-xs font-semibold text-[#B02E12]">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Konfirmasi Kata Sandi --}}
                    <div class="grid gap-1.5">
                        <label for="password_confirmation" class="text-sm font-semibold">Konfirmasi Kata Sandi</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            wire:model="password_confirmation"
                            placeholder="Ulangi kata sandi"
                            autocomplete="new-password"
                            required
                            class="w-full rounded-ta border-[1.5px] border-ink bg-paper px-3.5 py-2.5 text-base text-ink placeholder:text-muted focus-visible:bg-cream focus-visible:outline-3 focus-visible:outline-yellow"
                        />
                    </div>
                </div>
            </div>

            {{-- Tombol Daftar --}}
            <div>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-ta border-[1.5px] border-ink bg-yellow px-5 py-3 text-base font-semibold text-ink transition hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="register">Daftar Akun</span>
                    <span wire:loading wire:target="register">Mendaftar…</span>
                </button>
            </div>
        </form>

        <div class="mt-6 border-t-[1.5px] border-ink/20 pt-4 text-center text-sm">
            <span class="text-muted">Sudah punya akun?</span>
            <a href="{{ route('login') }}" class="font-semibold underline hover:text-ink">Masuk di sini</a>
        </div>
    </div>
</div>
