@props(['title' => 'Seklov'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} | Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="m-0 flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar />
        </header>

        <main class="mx-auto w-full max-w-[1320px] flex-1 px-4 pb-16 pt-6 sm:px-6">
            {{ $slot }}
        </main>

        <footer class="bg-[#002f23] px-5 py-7 text-white sm:px-8">
            <div class="mx-auto flex max-w-[1272px] flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-[34px] rounded-[10px]">
                    <div>
                        <p class="text-[17px] font-extrabold">Seklov</p>
                        <p class="mt-0.5 text-[13px] text-white/72">Marketplace preloved mahasiswa Karawang.</p>
                    </div>
                </div>
                <p class="text-[12px] text-white/72 sm:text-[13px]">© {{ date('Y') }} Seklov. Untuk mahasiswa UNSIKA &amp; UBP.</p>
            </div>
        </footer>
    </body>
</html>