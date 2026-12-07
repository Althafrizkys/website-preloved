<x-layouts.auth title="Lupa Password" badge="key" :chips="false">
    <h1 class="text-center text-[22px] font-bold text-[#00382a]">Lupa Password?</h1>
    <p class="mt-1 text-center text-[14px] leading-relaxed text-[#5b6770]">
        Masukkan email kampusmu. Kami kirim kode 6 digit untuk mengatur ulang password.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-5">
        @csrf

        <div>
            <label for="email" class="sr-only">Email kampus</label>
            <div class="relative">
                <x-auth.icon name="mail" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#00523f]" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Email kampus" autocomplete="email" autofocus
                    class="block h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] pr-4 pl-12 text-[16px] text-[#1f2933] placeholder:text-[#6b7a82] outline-none transition focus:border-[#00523f] focus:bg-[#f3f8f5]">
            </div>
            @error('email')
                <p class="mt-1.5 px-4 text-[13px] text-[#c0392b]">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
            class="mt-5 h-12 w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-semibold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110 active:scale-[0.99]">
            Kirim Kode
        </button>
    </form>

    <a href="{{ route('login') }}" class="mt-5 flex items-center justify-center gap-1.5 text-[14px] font-semibold text-[#00523f] hover:underline">
        <x-auth.icon name="arrow-left" class="size-4" />
        Kembali ke Login
    </a>
</x-layouts.auth>
