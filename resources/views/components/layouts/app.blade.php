@props(['title' => 'Seklov', 'description' => null, 'image' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} | Seklov</title>
        <x-meta-tags :title="$title.' | Seklov'" :description="$description ?? 'Jual-beli barang preloved khusus mahasiswa UNSIKA & UBP. Nego lewat chat, COD di titik resmi kampus.'" :image="$image" />
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
    </head>
    <body class="m-0 flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar />
        </header>

        <main class="mx-auto w-full max-w-[1320px] flex-1 px-4 pb-16 pt-6 sm:px-6">
            {{ $slot }}
        </main>

        <x-site-footer />
    </body>
</html>