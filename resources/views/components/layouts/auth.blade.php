@props([
    'title' => 'Seklov',
    'badge' => null,      // nama ikon di atas kartu; kosong = logo Seklov
    'chips' => true,      // tampilkan 3 keunggulan di bawah kartu
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title }} - {{ config('app.name', 'Seklov') }}</title>
        <x-meta-tags
            :title="$title.' | Seklov'"
            description="Halaman akun Seklov untuk mahasiswa UNSIKA dan UBP Karawang."
            :noindex="true"
        />
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
    </head>
    <body class="m-0 min-h-screen bg-[#002f23] font-['Plus_Jakarta_Sans',ui-sans-serif,system-ui,sans-serif] text-[#1f2933] antialiased">
        {{-- Latar gradasi hijau dengan dua cahaya lembut --}}
        <div class="relative flex min-h-screen flex-col overflow-hidden px-4 pt-5 pb-10 sm:px-8 sm:pt-6"
            style="background:
                radial-gradient(circle at 12% 12%, rgba(159, 225, 203, 0.40), transparent 40%),
                radial-gradient(circle at 90% 92%, rgba(20, 214, 160, 0.55), transparent 48%),
                linear-gradient(135deg, #002f23 0%, #00523f 50%, #0b8f6c 100%);">

            {{-- Pola titik tipis --}}
            <div class="pointer-events-none absolute inset-0 [background-image:radial-gradient(rgba(255,255,255,0.10)_1px,transparent_1px)] [background-size:18px_18px]"></div>

            {{-- Logo kecil di pojok kiri atas --}}
            <a href="{{ route('home') }}" class="relative z-10 flex w-fit items-center gap-2 text-[16px] font-bold text-white">
                <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-8 rounded-[10px] ring-1 ring-white/30">
                Seklov
            </a>

            <main class="relative z-10 flex w-full flex-1 flex-col items-center justify-center pt-10 pb-4">
                {{-- Kartu: warna putih kehijauan lembut (bukan #ffffff) agar nyaman di mata --}}
                <div class="relative w-full max-w-[400px] rounded-[24px] bg-[#f3f8f5] px-5 pt-12 pb-6 shadow-[0_16px_40px_rgba(0,30,22,0.30)] sm:px-7">

                    {{-- Logo atau ikon yang melayang di tepi atas kartu --}}
                    <div class="absolute -top-8 left-1/2 -translate-x-1/2">
                        @if ($badge)
                            <div class="flex size-[60px] items-center justify-center rounded-[18px] border-[3px] border-[#f3f8f5] bg-linear-to-br from-[#00523f] to-[#0b8f6c] text-white shadow-[0_6px_16px_rgba(0,30,22,0.30)]">
                                <x-auth.icon :name="$badge" class="size-7" />
                            </div>
                        @else
                            <div class="rounded-[22px] bg-[#f3f8f5] p-[5px] shadow-[0_6px_16px_rgba(0,30,22,0.25)]">
                                <img src="{{ asset('images/logo-seklov.png') }}" alt="Logo Seklov" class="block size-14 rounded-[17px]">
                            </div>
                        @endif
                    </div>

                    {{ $slot }}
                </div>

                @if ($chips)
                    {{-- Tiga keunggulan Seklov --}}
                    <div class="mt-6 flex max-w-[400px] flex-wrap justify-center gap-2">
                        @foreach ([['map-pin', 'COD di kampus'], ['message', 'Nego langsung'], ['school', 'Khusus mahasiswa']] as [$icon, $label])
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/[0.14] px-3 py-1.5 text-[13px] text-white">
                                <x-auth.icon :name="$icon" class="size-4 text-[#b7f0dc]" />
                                {{ $label }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </main>
        </div>

        <script nonce="{{ Vite::cspNonce() }}">
            // Tombol mata: tampilkan atau sembunyikan isi password.
            document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
                const input = button.closest('[data-password-field]').querySelector('input');
                button.addEventListener('click', function () {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                    button.querySelector('[data-icon-show]').classList.toggle('hidden', show);
                    button.querySelector('[data-icon-hide]').classList.toggle('hidden', !show);
                });
            });
        </script>

        {{ $scripts ?? '' }}
    </body>
</html>
