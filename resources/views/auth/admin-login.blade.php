<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - {{ config('app.name', 'Seklov') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-gradient-to-br from-[#063f2e] via-[#0a5b43] to-[#118260] px-4 py-12 font-['Inter'] text-[#1e293b] antialiased">

    {{-- Brand Pojok Kiri Atas --}}
    <a href="{{ route('home') }}"
       class="fixed left-5 top-5 z-20 inline-flex items-center gap-2.5 text-white transition hover:opacity-90 sm:left-7 sm:top-6">
        <span class="grid size-8 place-items-center rounded-[9px] bg-white/15 backdrop-blur-xs">
            <svg class="size-4 text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2L3 6.5l9 4.5 7.5-3.75V12h1.5V6.5L12 2zm-5 8.5V19a2 2 0 002 2h6a2 2 0 002-2v-8.5l-5 2.5-5-2.5z"/>
            </svg>
        </span>
        <span class="font-['Poppins'] text-[17px] font-bold tracking-tight">Seklov</span>
    </a>

    {{-- Kartu Login Utama --}}
    <div class="relative mt-6 w-full max-w-[400px] rounded-[24px] bg-white px-7 pb-8 pt-12 shadow-[0_24px_60px_rgba(0,0,0,0.22)] sm:px-9">

        {{-- Lencana Ikon di Atas Kartu --}}
        <div class="absolute -top-8 left-1/2 -translate-x-1/2">
            <div class="grid size-16 place-items-center rounded-[18px] border-4 border-white bg-gradient-to-br from-[#064e3b] to-[#0f766e] shadow-md">
                <svg class="size-8 text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 3L2 8l10 5 8-4v6h2V8L12 3zm-6 7.5V19a2 2 0 002 2h8a2 2 0 002-2v-8.5l-6 3-6-3z"/>
                </svg>
            </div>
        </div>

        {{-- Judul --}}
        <div class="text-center">
            <span class="inline-block rounded-full bg-[#e6f2ee] px-3 py-0.5 text-[11px] font-semibold text-[#084734]">
                Panel Administrator
            </span>
            <h1 class="mt-2 font-['Poppins'] text-[22px] font-bold tracking-tight text-[#084734]">
                Halo, selamat datang
            </h1>
            <p class="mt-1 text-[13px] text-[#64748b]">
                Masuk dengan akun administrator Seklov
            </p>
        </div>

        {{-- Pesan Status / Error --}}
        @if (session('status'))
            <div class="mt-4 rounded-[12px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.5 py-2.5 text-center text-[12px] font-medium text-[#166534]">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mt-4 rounded-[12px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-center text-[12px] font-medium text-[#b91c1c]">
                {{ session('error') }}
            </div>
        @endif

        {{-- Form Login Admin (Route & input name tetap sama) --}}
        <form method="POST" action="{{ route('admin.login') }}" class="mt-6 space-y-3.5">
            @csrf

            {{-- Input Email --}}
            <div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#64748b]">
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="14" rx="2.5"/>
                            <path d="M3 7l9 6 9-6"/>
                        </svg>
                    </span>
                    <input id="email"
                           name="email"
                           type="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="email"
                           placeholder="Email admin"
                           class="h-12 w-full rounded-[12px] border border-transparent bg-[#eef3f8] pl-11 pr-4 text-[14px] font-medium text-[#0f172a] placeholder:text-[#94a3b8] transition focus:border-[#0d6e52] focus:bg-white focus:outline-none">
                </div>
                @error('email')
                    <p class="mt-1.5 text-[12px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Input Password --}}
            <div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#64748b]">
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="5" y="11" width="14" height="10" rx="2.5"/>
                            <path d="M8 11V7a4 4 0 118 0v4"/>
                        </svg>
                    </span>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           autocomplete="current-password"
                           placeholder="Password"
                           class="h-12 w-full rounded-[12px] border border-transparent bg-[#eef3f8] pl-11 pr-11 text-[14px] font-medium text-[#0f172a] placeholder:text-[#94a3b8] transition focus:border-[#0d6e52] focus:bg-white focus:outline-none">

                    <button type="button"
                            onclick="toggleAdminPassword()"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-3 flex items-center text-[#64748b] hover:text-[#0f172a]">
                        <svg id="eyeIconShow" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg id="eyeIconHide" class="hidden size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 4.2A10.4 10.4 0 0112 4c6.5 0 10 8 10 8a17.6 17.6 0 01-3.2 4.3M6.7 6.7C4.2 8.4 2 12 2 12s3.5 8 10 8a9.8 9.8 0 004.8-1.2"/>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1.5 text-[12px] font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tombol Masuk --}}
            <div class="pt-2">
                <button type="submit"
                        class="h-12 w-full cursor-pointer rounded-full bg-gradient-to-r from-[#064e3b] to-[#118260] text-[14px] font-semibold text-white shadow-[0_8px_20px_rgba(6,78,59,0.3)] transition hover:brightness-105 active:scale-[0.99]">
                    Masuk
                </button>
            </div>
        </form>

        {{-- Link Kembali ke Login Mahasiswa --}}
        <p class="mt-5 text-center text-[12.5px] text-[#64748b]">
            Bukan admin?
            <a href="{{ route('login') }}" class="font-semibold text-[#084734] hover:underline">
                Masuk sebagai mahasiswa
            </a>
        </p>
    </div>

    {{-- Badge Fitur Bawah --}}
    <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5 text-[11.5px] font-medium text-white/90">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 backdrop-blur-xs">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            Akses Terbatas Admin
        </span>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 backdrop-blur-xs">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 21s-6-5.3-6-10a6 6 0 1112 0c0 4.7-6 10-6 10z"/>
                <circle cx="12" cy="11" r="2"/>
            </svg>
            Kelola Titik COD
        </span>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 backdrop-blur-xs">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Moderasi Marketplace
        </span>
    </div>

    <script>
        function toggleAdminPassword() {
            const input = document.getElementById('password');
            const eyeShow = document.getElementById('eyeIconShow');
            const eyeHide = document.getElementById('eyeIconHide');

            if (input.type === 'password') {
                input.type = 'text';
                eyeShow.classList.add('hidden');
                eyeHide.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeShow.classList.remove('hidden');
                eyeHide.classList.add('hidden');
            }
        }
    </script>
</body>
</html>