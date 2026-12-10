{{-- Tombol masuk/daftar dengan Google. Tidak tampil kalau Client ID Google belum diisi di .env. --}}
@props(['label' => 'Masuk dengan Google'])

@if (\App\Http\Controllers\Auth\GoogleAuthController::enabled())
    <div class="my-4 flex items-center gap-3 text-[13px] text-[#6b7a82]" aria-hidden="true">
        <span class="h-px flex-1 bg-[#cfe0d7]"></span>
        atau
        <span class="h-px flex-1 bg-[#cfe0d7]"></span>
    </div>

    <a href="{{ route('google.redirect') }}"
        class="flex h-12 w-full items-center justify-center gap-2.5 rounded-full bg-white text-[15px] font-semibold text-[#1f2933] shadow-[inset_0_0_0_1.5px_#cfe0d7] transition hover:shadow-[inset_0_0_0_1.5px_#00523f] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00523f]">
        <svg class="size-5" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
            <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
        </svg>
        {{ $label }}
    </a>
@endif

@error('google')
    <p class="mt-3 rounded-2xl bg-[#fdecec] px-4 py-2.5 text-center text-[13px] text-[#9b3434]" role="alert">{{ $message }}</p>
@enderror
