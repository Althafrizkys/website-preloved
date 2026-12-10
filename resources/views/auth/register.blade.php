@php
    $field = 'block h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] pl-12 text-[16px] text-[#1f2933] placeholder:text-[#6b7a82] outline-none transition focus:border-[#00523f] focus:bg-[#f3f8f5]';
    $icon = 'pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#00523f]';
    $error = 'mt-1.5 px-4 text-[13px] text-[#c0392b]';
    $eye = 'absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer rounded-full p-1.5 text-[#6b7a82] hover:text-[#00523f]';
@endphp

<x-layouts.auth title="Sign Up" badge="user-plus">
    <h1 class="text-center text-[22px] font-bold text-[#00382a]">Buat akun Seklov</h1>
    <p class="mt-1 text-center text-[14px] text-[#5b6770]">Pakai email kampus UNSIKA atau UBP</p>

    <form method="POST" action="{{ url('/register') }}" class="mt-5 space-y-3">
        @csrf

        <div>
            <label for="name" class="sr-only">Nama lengkap</label>
            <div class="relative">
                <x-auth.icon name="user-plus" :class="$icon" />
                <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama lengkap" autocomplete="name" maxlength="255"
                    class="{{ $field }} pr-4">
            </div>
            @error('name')
                <p class="{{ $error }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="sr-only">Email kampus</label>
            <div class="relative">
                <x-auth.icon name="mail" :class="$icon" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Email kampus" autocomplete="email"
                    class="{{ $field }} pr-4">
            </div>
            @error('email')
                <p class="{{ $error }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="npm" class="sr-only">NPM atau NIM</label>
            <div class="relative">
                <x-auth.icon name="id" :class="$icon" />
                <input id="npm" name="npm" type="text" value="{{ old('npm') }}" placeholder="NPM / NIM" inputmode="numeric"
                    class="{{ $field }} pr-4">
            </div>
            @error('npm')
                <p class="{{ $error }}">{{ $message }}</p>
            @else
                <p class="mt-1.5 px-4 text-[12px] text-[#6b7a82]">UNSIKA: sama dengan angka di email. UBP: isi NIM kamu.</p>
            @enderror
        </div>

        <div>
            <label for="password" class="sr-only">Buat password</label>
            <div class="relative" data-password-field>
                <x-auth.icon name="lock" :class="$icon" />
                <input id="password" name="password" type="password" placeholder="Buat password (min. 8 karakter)" autocomplete="new-password"
                    class="{{ $field }} pr-12">
                <button type="button" data-toggle-password aria-label="Tampilkan password" class="{{ $eye }}">
                    <x-auth.icon name="eye" data-icon-show />
                    <x-auth.icon name="eye-off" class="hidden size-5" data-icon-hide />
                </button>
            </div>
            @error('password')
                <p class="{{ $error }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="sr-only">Konfirmasi password</label>
            <div class="relative" data-password-field>
                <x-auth.icon name="lock" :class="$icon" />
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi password" autocomplete="new-password"
                    class="{{ $field }} pr-12">
                <button type="button" data-toggle-password aria-label="Tampilkan password" class="{{ $eye }}">
                    <x-auth.icon name="eye" data-icon-show />
                    <x-auth.icon name="eye-off" class="hidden size-5" data-icon-hide />
                </button>
            </div>
        </div>

        <button type="submit"
            class="!mt-5 h-12 w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-semibold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110 active:scale-[0.99]">
            Daftar
        </button>
    </form>

    <x-auth.google-button label="Daftar dengan Google" />

    <p class="mt-5 text-center text-[14px] text-[#5b6770]">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-[#00523f] hover:underline">Masuk</a>
    </p>
</x-layouts.auth>
