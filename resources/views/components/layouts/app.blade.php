@props([
    'title' => 'Seklov',
    'description' => 'Seklov adalah marketplace preloved mahasiswa UNSIKA dan UBP Karawang. Jual beli barang bekas berkualitas dengan COD di titik temu kampus.',
    'image' => null,
    'noindex' => false,
])
@php
    $noindex = $noindex || ! request()->routeIs('home', 'products.show', 'store.show', 'about', 'faq');
    $fullTitle = $title === 'Seklov'
        ? 'Seklov - Marketplace Preloved Mahasiswa Karawang'
        : $title . ' | Seklov';
    $canonical = rtrim(config('app.url'), '/') . request()->getPathInfo();
    $ogImage = $image ?: asset('images/og-seklov.jpg');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $fullTitle }}</title>
        <x-meta-tags :title="$fullTitle" :description="$description" :image="$ogImage" :noindex="$noindex" />
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
        {{ $head ?? '' }}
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