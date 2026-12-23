@props([
    'title' => 'Seklov — Marketplace Preloved Mahasiswa',
    'description' => 'Jual-beli barang preloved khusus mahasiswa UNSIKA & UBP. Nego lewat chat, COD di titik resmi kampus.',
    'image' => null,
    'type' => 'website',
    'noindex' => false,
])
@php
    // Pratinjau link (WhatsApp, Instagram, Telegram, X): gambar harus berupa URL absolut.
    $image = $image ?: asset('images/og-seklov.jpg');
    $image = \Illuminate\Support\Str::startsWith($image, ['http://', 'https://']) ? $image : url($image);
    $description = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $description))), 160);
    $noindex = $noindex || ! request()->routeIs('home', 'products.show', 'store.show', 'about', 'faq');
    $canonical = rtrim(config('app.url'), '/') . request()->getPathInfo();
@endphp
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
<meta name="robots" content="{{ $noindex ? 'noindex, nofollow' : 'index, follow' }}">
<meta property="og:site_name" content="Seklov">
<meta property="og:locale" content="id_ID">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:alt" content="{{ $title }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
<meta name="theme-color" content="#00523f">
