{{-- Tampilan halaman error Seklov. Sengaja tanpa navbar/query database agar tetap tampil saat server bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Seklov</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
    @vite(['resources/css/app.css'])
    <x-page-transition />
</head>
<body class="m-0 flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
    <header class="px-4 pt-4 sm:px-6 sm:pt-6">
        <div class="mx-auto flex h-16 max-w-[1272px] items-center rounded-[24px] bg-[#00523f] px-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 text-white">
                <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-9 rounded-[11px]">
                <span class="text-[19px] font-extrabold">Seklov</span>
            </a>
        </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
        <section class="grid w-full max-w-[920px] items-center gap-6 overflow-hidden rounded-[32px] border border-[#e1ece6] bg-white p-6 sm:p-10 md:grid-cols-[1.2fr_1fr]">
            <div>
                <p class="text-[72px] leading-none font-extrabold tracking-[-0.04em] text-[#00523f] sm:text-[96px]">@yield('code')</p>
                <h1 class="mt-3 text-[26px] leading-tight font-extrabold text-[#00382a] sm:text-[30px]">@yield('heading')</h1>
                <p class="mt-3 text-[16px] leading-relaxed text-[#3f5249]">@yield('message')</p>
                <div class="mt-6 flex flex-wrap gap-2.5">
                    <a href="{{ url('/') }}" class="inline-flex h-12 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-6 text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.25)] transition hover:brightness-110">Ke Beranda</a>
                    <a href="{{ url('/') }}" data-history-back class="inline-flex h-12 items-center rounded-full bg-[#e4eee9] px-6 text-[15px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Kembali</a>
                    @hasSection('extra')
                        @yield('extra')
                    @endif
                </div>
            </div>
            <div class="flex justify-center rounded-[26px] bg-[#dcefe6] px-4 pt-6">
                <img src="{{ asset('images/karakter-mahasiswa.png') }}" alt="" class="w-full max-w-[300px]">
            </div>
        </section>
    </main>

    <footer class="px-4 pb-6 text-center text-[13px] text-[#5b6770]">
        Butuh bantuan? Email <a href="mailto:seklov.app@gmail.com" class="font-bold text-[#00523f] underline">seklov.app@gmail.com</a>
    </footer>

    <script nonce="{{ Vite::cspNonce() }}">
        document.querySelector('[data-history-back]').addEventListener('click', (event) => {
            if (history.length > 1) {
                event.preventDefault();
                history.back();
            }
        });
    </script>
</body>
</html>
