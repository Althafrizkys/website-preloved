@php
    $field = 'block h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] pr-12 pl-12 text-[16px] text-[#1f2933] placeholder:text-[#6b7a82] outline-none transition focus:border-[#00523f] focus:bg-[#f3f8f5]';
    $icon = 'pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#00523f]';
    $eye = 'absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer rounded-full p-1.5 text-[#6b7a82] hover:text-[#00523f]';
@endphp

<x-layouts.auth title="Password Baru" badge="lock-check" :chips="false">
    <h1 class="text-center text-[22px] font-bold text-[#00382a]">Password Baru</h1>
    <p class="mt-1 text-center text-[14px] text-[#5b6770]">Buat password baru untuk akunmu, minimal 8 karakter</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-3">
        @csrf

        <div>
            <label for="password" class="sr-only">Password baru</label>
            <div class="relative" data-password-field>
                <x-auth.icon name="lock" :class="$icon" />
                <input id="password" name="password" type="password" placeholder="Password baru" autocomplete="new-password" autofocus
                    class="{{ $field }}">
                <button type="button" data-toggle-password aria-label="Tampilkan password" class="{{ $eye }}">
                    <x-auth.icon name="eye" data-icon-show />
                    <x-auth.icon name="eye-off" class="hidden size-5" data-icon-hide />
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 px-4 text-[13px] text-[#c0392b]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="sr-only">Konfirmasi password</label>
            <div class="relative" data-password-field>
                <x-auth.icon name="lock" :class="$icon" />
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi password" autocomplete="new-password"
                    class="{{ $field }}">
                <button type="button" data-toggle-password aria-label="Tampilkan password" class="{{ $eye }}">
                    <x-auth.icon name="eye" data-icon-show />
                    <x-auth.icon name="eye-off" class="hidden size-5" data-icon-hide />
                </button>
            </div>
        </div>

        <button type="submit"
            class="!mt-5 h-12 w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-semibold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110 active:scale-[0.99]">
            Simpan Password
        </button>
    </form>

    <a href="{{ route('login') }}" class="mt-5 flex items-center justify-center gap-1.5 text-[14px] font-semibold text-[#00523f] hover:underline">
        <x-auth.icon name="arrow-left" class="size-4" />
        Kembali ke Login
    </a>
</x-layouts.auth>
