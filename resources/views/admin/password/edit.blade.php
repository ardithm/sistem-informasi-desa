<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-[22px] font-bold leading-tight text-adm-text-main">
                Ubah Kata Sandi
            </h2>
            <p class="text-[13px] text-adm-text-muted mt-0.5">
                Ganti kata sandi akun <strong class="text-adm-text-main">{{ Auth::user()->username }}</strong>.
            </p>
        </div>
    </x-slot>

    <div class="max-w-xl space-y-6">
        @if (session('success'))
        <div class="rounded-[12px] border border-adm-green-fg/20 bg-adm-green-bg px-4 py-3 text-[13px] font-medium text-adm-green-fg shadow-sm">
            {{ session('success') }}
        </div>
        @endif

        <div class="rounded-[12px] border border-adm-border bg-white shadow-sm overflow-hidden">
            <div class="border-b border-adm-border px-6 py-4 bg-adm-canvas/30">
                <h3 class="text-[15px] font-semibold text-adm-text-main">Kata Sandi Baru</h3>
                <p class="text-[12px] text-adm-text-muted mt-0.5">
                    Minimal 8 karakter dan berbeda dari kata sandi saat ini. Jika lupa kata sandi, minta
                    Super Administrator mengatur ulang lewat Kelola Akun.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.password.update') }}" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-[12px] font-semibold uppercase tracking-wider text-adm-text-muted mb-1.5">
                        Kata Sandi Saat Ini <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="current_password" id="current_password" required autocomplete="current-password"
                           class="block w-full h-[38px] rounded-[8px] border border-adm-border bg-adm-input px-3.5 text-[13px] text-adm-text-main focus:border-adm-primary focus:ring-adm-primary @error('current_password') border-red-400 @enderror">
                    @error('current_password')
                        <p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-[12px] font-semibold uppercase tracking-wider text-adm-text-muted mb-1.5">
                        Kata Sandi Baru <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password"
                           class="block w-full h-[38px] rounded-[8px] border border-adm-border bg-adm-input px-3.5 text-[13px] text-adm-text-main focus:border-adm-primary focus:ring-adm-primary @error('password') border-red-400 @enderror">
                    @error('password')
                        <p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[12px] font-semibold uppercase tracking-wider text-adm-text-muted mb-1.5">
                        Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password"
                           class="block w-full h-[38px] rounded-[8px] border border-adm-border bg-adm-input px-3.5 text-[13px] text-adm-text-main focus:border-adm-primary focus:ring-adm-primary">
                </div>

                <div class="flex items-center justify-end pt-4 border-t border-adm-border">
                    <button type="submit"
                            class="inline-flex items-center justify-center h-[38px] rounded-[8px] bg-adm-primary px-5 text-[13px] font-medium text-white transition hover:bg-adm-primary-hover shadow-sm border border-transparent">
                        Simpan Kata Sandi
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
