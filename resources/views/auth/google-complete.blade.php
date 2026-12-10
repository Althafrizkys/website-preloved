@php
    $field = 'block h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] pl-12 text-[16px] text-[#1f2933] placeholder:text-[#6b7a82] outline-none transition focus:border-[#00523f] focus:bg-[#f3f8f5]';
    $icon = 'pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#00523f]';
    $error = 'mt-1.5 px-4 text-[13px] text-[#c0392b]';
    $isUnsika = ($campus['campus'] ?? null) === 'UNSIKA';
@endphp

<x-layouts.auth title="Lengkapi data diri" badge="user-plus">
    <h1 class="text-center text-[22px] font-bold text-[#00382a]">Satu langkah lagi</h1>
    <p class="mt-1 text-center text-[14px] text-[#5b6770]">Data ini dipakai penjual dan pembeli untuk mengenalimu</p>

    {{-- Langkah 1 (Google) sudah, langkah 2 (data diri) sekarang --}}
    <div class="mt-5 flex gap-1.5" aria-hidden="true">
        <span class="h-1.5 flex-1 rounded-full bg-[#00523f]"></span>
        <span class="h-1.5 flex-1 rounded-full bg-[#00523f]"></span>
    </div>
    <p class="mt-2 flex items-center gap-1.5 text-[12px] font-bold text-[#00523f]">
        Langkah 2 dari 2 · Google tersambung
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
    </p>

    <form method="POST" action="{{ route('google.complete') }}" class="mt-4 space-y-3">
        @csrf

        <div>
            <label for="email" class="sr-only">Email kampus</label>
            <div class="relative">
                <x-auth.icon name="mail" :class="$icon" />
                <input id="email" type="email" value="{{ $signup['email'] }}" readonly aria-describedby="email-note"
                    class="block h-12 w-full truncate rounded-full bg-[#f3f8f5] pr-20 pl-12 text-[15px] text-[#1f2933] shadow-[inset_0_0_0_1.5px_#cfe0d7] outline-none">
                <span id="email-note" class="absolute top-1/2 right-4 -translate-y-1/2 text-[12px] font-bold text-[#00523f]">terkunci</span>
            </div>
        </div>

        <div>
            <label for="name" class="sr-only">Nama lengkap</label>
            <div class="relative">
                <x-auth.icon name="user-plus" :class="$icon" />
                <input id="name" name="name" type="text" value="{{ old('name', $signup['name']) }}" placeholder="Nama lengkap" autocomplete="name" maxlength="255" required
                    class="{{ $field }} pr-4">
            </div>
            @error('name')
                <p class="{{ $error }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="npm" class="sr-only">NPM atau NIM</label>
            <div class="relative">
                <x-auth.icon name="id" :class="$icon" />
                <input id="npm" name="npm" type="text" value="{{ old('npm') }}" placeholder="NPM / NIM" inputmode="numeric" required
                    class="{{ $field }} pr-4">
            </div>
            @error('npm')
                <p class="{{ $error }}">{{ $message }}</p>
            @else
                <p class="mt-1.5 px-4 text-[12px] text-[#6b7a82]">{{ $isUnsika ? 'Harus sama dengan angka di email kampusmu.' : 'Isi NIM kamu.' }}</p>
            @enderror
        </div>

        <fieldset>
            <legend class="sr-only">Jenis kelamin</legend>
            <div class="flex gap-2">
                @foreach (['Laki-laki', 'Perempuan'] as $gender)
                    <label class="flex-1">
                        <input type="radio" name="gender" value="{{ $gender }}" class="peer sr-only" @checked(old('gender') === $gender) required>
                        <span class="flex h-11 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] text-[14px] font-bold text-[#00523f] transition peer-checked:bg-[#00523f] peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#00523f]">{{ $gender }}</span>
                    </label>
                @endforeach
            </div>
            @error('gender')
                <p class="{{ $error }}">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label class="flex cursor-pointer items-start gap-2.5 px-1 text-[13px] text-[#5b6770]">
                <input type="checkbox" name="terms" value="1" @checked(old('terms')) required class="mt-0.5 size-4 shrink-0 cursor-pointer accent-[#00523f]">
                <span>Saya setuju dengan <a href="{{ route('help.show', 'syarat-ketentuan') }}" target="_blank" class="font-bold text-[#00523f] hover:underline">Syarat &amp; Ketentuan</a> dan <a href="{{ route('help.show', 'kebijakan-privasi') }}" target="_blank" class="font-bold text-[#00523f] hover:underline">Kebijakan Privasi</a> Seklov</span>
            </label>
            @error('terms')
                <p class="{{ $error }}">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
            class="!mt-5 h-12 w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-semibold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110 active:scale-[0.99]">
            Selesai
        </button>
    </form>

    <p class="mt-5 text-center text-[14px] text-[#5b6770]">
        Bukan akunmu? <a href="{{ route('login') }}" class="font-bold text-[#00523f] hover:underline">Kembali ke login</a>
    </p>
</x-layouts.auth>
