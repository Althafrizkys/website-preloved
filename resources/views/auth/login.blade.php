@php
    $field = 'block h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] pl-12 text-[16px] text-[#1f2933] placeholder:text-[#6b7a82] outline-none transition focus:border-[#00523f] focus:bg-[#f3f8f5]';
@endphp

<x-layouts.auth title="Log in">
    <h1 class="text-center text-[22px] font-bold text-[#00382a]">Halo, selamat datang</h1>
    <p class="mt-1 text-center text-[14px] text-[#5b6770]">Masuk dengan email kampusmu</p>

    @if (session('status'))
        <p class="mt-4 rounded-2xl bg-[#dcefe6] px-4 py-2.5 text-center text-[14px] text-[#00523f]">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-5">
        @csrf

        <div>
            <label for="email" class="sr-only">Email kampus</label>
            <div class="relative">
                <x-auth.icon name="mail" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#00523f]" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Email kampus" autocomplete="email"
                    class="{{ $field }} pr-4">
            </div>
            @error('email')
                <p class="mt-1.5 px-4 text-[13px] text-[#c0392b]">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-3">
            <label for="password" class="sr-only">Password</label>
            <div class="relative" data-password-field>
                <x-auth.icon name="lock" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#00523f]" />
                <input id="password" name="password" type="password" placeholder="Password" autocomplete="current-password"
                    class="{{ $field }} pr-12">
                <button type="button" data-toggle-password aria-label="Tampilkan password"
                    class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer rounded-full p-1.5 text-[#6b7a82] hover:text-[#00523f]">
                    <x-auth.icon name="eye" data-icon-show />
                    <x-auth.icon name="eye-off" class="hidden size-5" data-icon-hide />
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 px-4 text-[13px] text-[#c0392b]">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-2 text-right">
            <a href="{{ route('password.request') }}" class="px-2 text-[13px] font-medium text-[#00523f] hover:underline">Lupa Password?</a>
        </div>

        <button type="submit"
            class="mt-4 h-12 w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-semibold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110 active:scale-[0.99]">
            Masuk
        </button>
    </form>

    <x-auth.google-button />

    <p class="mt-5 text-center text-[14px] text-[#5b6770]">
        Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-[#00523f] hover:underline">Daftar</a>
    </p>
</x-layouts.auth>
