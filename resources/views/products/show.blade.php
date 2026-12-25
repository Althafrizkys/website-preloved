@php
    $foto = $product->media->firstWhere('media_type', 'foto');
    $fotoUrl = $foto
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($foto->media_url)
        : null;
    $deskripsi = \Illuminate\Support\Str::limit(trim(strip_tags($product->description ?? '')), 155);
    $skema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->product_name,
        'description' => $deskripsi,
        'itemCondition' => $product->condition === 'Baru'
            ? 'https://schema.org/NewCondition'
            : 'https://schema.org/UsedCondition',
        'offers' => [
            '@type' => 'Offer',
            'url' => route('products.show', $product),
            'priceCurrency' => 'IDR',
            'price' => (int) $product->price,
            'availability' => $product->status === 'tersedia' && $product->stock > 0
                ? 'https://schema.org/InStock'
                : 'https://schema.org/SoldOut',
        ],
    ];
    if ($fotoUrl) {
        $skema['image'] = [$fotoUrl];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $product->product_name }} — Seklov</title>
        @php
            $shareCover = $product->media->firstWhere('media_type', 'foto');
        @endphp
        <x-meta-tags
            type="product"
            :title="$product->product_name.' — Rp'.number_format((float) $product->price, 0, ',', '.')"
            :description="$product->condition.' · '.($product->category?->category_name ?? 'Preloved').' · COD di '.($product->seller?->campus ?? 'kampus').'. '.$product->description"
            :image="$shareCover ? \Illuminate\Support\Facades\Storage::disk('public')->url($shareCover->media_url) : null"
        />
        <meta property="product:price:amount" content="{{ (int) $product->price }}">
        <meta property="product:price:currency" content="IDR">
        <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">
            {!! json_encode($skema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
    </head>
    <body class="flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-5">
            <x-navbar detail />
        </header>

        @php
            $photos = $product->media->where('media_type', 'foto')->values();
            $cover = $photos->first();
            $sellerName = trim((string) ($product->seller?->name ?? '')) ?: 'Penjual Seklov';
            $sellerInitial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($sellerName, 0, 1));
        @endphp

        <main class="mx-auto w-full flex-1 max-w-[1184px] px-4 pb-14 pt-5 sm:px-6 sm:pt-6">
            <nav class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('home', ['kategori' => $product->category_id]) }}" class="font-medium text-[#00523f] hover:underline">{{ $product->category->category_name }}</a>
                <span aria-hidden="true">/</span>
                <span class="min-w-0 truncate font-semibold text-[#1f2933]">{{ $product->product_name }}</span>
            </nav>

            @if ($product->status === 'diarsipkan')
                <p role="status" class="mt-4 rounded-[18px] bg-[#fff3d6] px-4 py-3 text-[14px] font-medium text-[#7a5600]">Barang ini diarsipkan dan tidak tampil untuk pengguna lain. Riwayatnya tetap tersimpan.</p>
            @elseif ($product->status !== 'tersedia' || $product->stock < 1)
                <div role="status" class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] text-[#9b3434]">
                    <p class="font-bold">{{ $product->status === 'terjual' ? 'Barang ini sudah terjual.' : 'Stok barang ini sedang habis.' }}</p>
                    @if ($relatedProducts->isNotEmpty())
                        <a href="#related-title" class="font-bold text-[#00523f] underline">Lihat barang serupa</a>
                    @else
                        <a href="{{ route('home') }}" class="font-bold text-[#00523f] underline">Cari barang lain</a>
                    @endif
                </div>
            @endif
            @if (session('error'))
                <p role="alert" class="mt-4 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]">{{ session('error') }}</p>
            @endif
            @if (session('success'))
                <p class="mt-4 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]">{{ session('success') }}</p>
            @endif
            @if ($errors->has('product_id') || $errors->has('quantity'))
                <p class="mt-4 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]" role="alert">{{ $errors->first('product_id') ?: $errors->first('quantity') }}</p>
            @endif

            <div class="mt-4 grid items-start gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:gap-6">
                {{-- Galeri foto --}}
                <section class="min-w-0 lg:col-start-1 lg:row-start-1" aria-label="Foto barang">
                    <div data-product-photo style="view-transition-name: foto-barang" class="relative overflow-hidden rounded-[24px] bg-[#dcefe6] sm:rounded-[28px]">
                        @if ($cover)
                            <img data-gallery-main src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover->media_url) }}" alt="{{ $product->product_name }}" class="aspect-square max-h-[560px] w-full object-contain">
                            <span class="absolute bottom-4 left-4 inline-flex items-center gap-1.5 rounded-full bg-[#001e16]/70 px-3 py-1.5 text-[13px] font-semibold text-white">
                                <span data-gallery-counter>1/{{ $photos->count() }} foto</span>
                            </span>
                        @else
                            <div class="flex aspect-square max-h-[560px] w-full flex-col items-center justify-center gap-2 text-[14px] font-medium text-[#00382a]/55">
                                <svg class="size-16" viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M8 11.5A3.5 3.5 0 0 1 11.5 8h25a3.5 3.5 0 0 1 3.5 3.5v25a3.5 3.5 0 0 1-3.5 3.5h-25A3.5 3.5 0 0 1 8 36.5v-25Z" stroke="currentColor" stroke-width="2.2"/><circle cx="18" cy="18" r="3" stroke="currentColor" stroke-width="2.2"/><path d="m10 33 9-9 6 6 4-4 9 9" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"/></svg>
                                Foto belum tersedia
                            </div>
                        @endif
                        @guest
                            <a href="{{ route('login') }}" title="Masuk untuk melaporkan barang" class="absolute right-4 top-4 inline-flex h-10 items-center gap-1.5 rounded-full bg-white/90 px-3.5 text-[13px] font-semibold text-[#5b6770] transition hover:text-[#a12b2b]"><svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 21V4m0 1c5-4 9 4 14 0v10c-5 4-9-4-14 0" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg> Laporkan</a>
                        @else
                            @if ((int) auth()->id() !== (int) $product->seller_id)
                                @if ($hasOpenReport)
                                    <span class="absolute right-4 top-4 inline-flex h-10 items-center gap-1.5 rounded-full bg-white/90 px-3.5 text-[13px] font-semibold text-[#5b6770]" title="Admin sedang meninjau laporanmu"><svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 21V4m0 1c5-4 9 4 14 0v10c-5 4-9-4-14 0" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg> Sudah dilaporkan</span>
                                @else
                                    <button type="button" data-report-open class="absolute right-4 top-4 inline-flex h-10 items-center gap-1.5 rounded-full bg-white/90 px-3.5 text-[13px] font-semibold cursor-pointer text-[#5b6770] transition hover:text-[#a12b2b]"><svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 21V4m0 1c5-4 9 4 14 0v10c-5 4-9-4-14 0" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg> Laporkan</button>
                                @endif
                            @endif
                        @endguest
                    </div>

                    @if ($photos->count() > 1)
                        <div class="mt-3 grid grid-cols-4 gap-2.5 sm:gap-3">
                            @foreach ($photos as $photo)
                                <button
                                    type="button"
                                    data-gallery-thumb="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->media_url) }}"
                                    aria-label="Lihat foto {{ $loop->iteration }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                    class="{{ $loop->first ? 'border-2 border-[#00523f]' : 'border border-[#e5e9ed]' }} aspect-square cursor-pointer overflow-hidden rounded-[18px] bg-[#e4eee9] p-0.5 transition hover:border-[#00523f]"
                                >
                                    <img src="{{ $photo->small_url }}" alt="" class="size-full rounded-[15px] object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @foreach ($product->media->where('media_type', 'video') as $video)
                        <video controls preload="metadata" class="mt-3 max-h-[320px] w-full rounded-[24px] bg-black">
                            <source src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($video->media_url) }}">
                            Browser tidak mendukung pemutaran video.
                        </video>
                    @endforeach
                </section>

                <aside class="flex min-w-0 flex-col gap-4 lg:col-start-2 lg:row-span-2 lg:row-start-1" aria-labelledby="product-title">
                    {{-- Kartu beli --}}
                    <div class="rounded-[24px] border border-[#e1ece6] bg-white p-5 shadow-[0_10px_28px_rgba(0,47,35,0.06)] sm:rounded-[28px] sm:p-6">
                        <h1 id="product-title" class="text-[22px] leading-tight font-extrabold tracking-[-0.02em] sm:text-[26px]">{{ $product->product_name }}</h1>
                        <p class="mt-2.5 text-[28px] leading-none font-extrabold text-[#00523f] sm:text-[32px]">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>

                        <div class="mt-4 flex flex-wrap items-center gap-1.5 text-[13px] font-bold">
                            <span class="rounded-full px-3 py-1.5 {{ $product->is_negotiable ? 'bg-[#00523f] text-white' : 'bg-[#e4eee9] text-[#1f2933]' }}">{{ $product->is_negotiable ? 'Bisa nego' : 'Harga pas' }}</span>
                            <span class="rounded-full bg-[#dcefe6] px-3 py-1.5 text-[#00523f]">{{ $product->condition }}</span>
                            <span class="rounded-full bg-[#e4eee9] px-3 py-1.5 text-[#1f2933]">{{ $product->category->category_name }}</span>
                            @if ($product->status !== 'tersedia')
                                <span class="rounded-full bg-[#fdecec] px-3 py-1.5 text-[#9b3434]">{{ $product->status === 'diarsipkan' ? 'Diarsipkan' : ucfirst($product->status) }}</span>
                            @endif
                            @auth
                                <form method="POST" action="{{ route('products.favorite', $product) }}" class="ml-auto" data-favorite-form>
                                    @csrf
                                    <button type="submit" aria-pressed="{{ $isFavorited ? 'true' : 'false' }}" aria-label="{{ $isFavorited ? 'Hapus dari favorit' : 'Simpan ke favorit' }}" title="{{ $isFavorited ? 'Hapus dari favorit' : 'Simpan ke favorit' }}" class="group/fav flex h-10 cursor-pointer items-center gap-1.5 rounded-full px-3 transition aria-pressed:bg-[#fdecec] aria-pressed:text-[#d6455d] {{ $isFavorited ? '' : 'bg-[#f3f8f5] text-[#5b6770] hover:text-[#d6455d]' }}">
                                        <svg class="size-[19px] group-aria-pressed/fav:fill-current" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20.8 8.8c0 5.2-8.8 10.1-8.8 10.1S3.2 14 3.2 8.8A4.3 4.3 0 0 1 12 6.7a4.3 4.3 0 0 1 8.8 2.1Z" stroke="currentColor" stroke-width="1.7"/></svg>
                                        <span data-favorite-count class="text-[13px] font-bold">{{ $favoriteCount }}</span>
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" aria-label="Masuk untuk menyimpan ke favorit" title="Masuk untuk menyimpan ke favorit" class="ml-auto flex h-10 items-center gap-1.5 rounded-full bg-[#f3f8f5] px-3 text-[#5b6770] transition hover:text-[#d6455d]">
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20.8 8.8c0 5.2-8.8 10.1-8.8 10.1S3.2 14 3.2 8.8A4.3 4.3 0 0 1 12 6.7a4.3 4.3 0 0 1 8.8 2.1Z" stroke="currentColor" stroke-width="1.7"/></svg>
                                    <span class="text-[13px] font-bold">{{ $favoriteCount }}</span>
                                </a>
                            @endauth
                        </div>

                        <div class="mt-5 border-t border-[#e1ece6] pt-5">
                            <h2 class="text-[14px] font-bold text-[#00382a]">Tentang produk</h2>
                            <p class="mt-1.5 line-clamp-3 whitespace-pre-line text-[14px] leading-relaxed text-[#5b6770]">{{ $product->description }}</p>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#e1ece6] pt-5">
                            <span class="text-[14px] font-semibold text-[#3f5249]">Stok tersedia: {{ number_format($product->stock, 0, ',', '.') }} unit</span>
                            <div class="inline-flex items-center gap-1 rounded-full bg-[#e4eee9] p-1">
                                <button type="button" data-product-qty-minus aria-label="Kurangi jumlah" @disabled($product->status !== 'tersedia' || $product->stock < 1) class="grid size-9 cursor-pointer place-items-center rounded-full bg-white text-[18px] font-bold text-[#00523f] disabled:cursor-not-allowed disabled:opacity-50">−</button>
                                <input type="number" data-product-quantity min="1" max="{{ max(1, $product->stock) }}" value="1" aria-label="Jumlah barang yang ingin dibeli" @disabled($product->status !== 'tersedia' || $product->stock < 1) class="h-9 w-11 border-0 bg-transparent p-0 text-center text-[15px] font-extrabold text-[#1f2933] outline-none focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                <button type="button" data-product-qty-plus aria-label="Tambah jumlah" @disabled($product->status !== 'tersedia' || $product->stock < 2) class="grid size-9 cursor-pointer place-items-center rounded-full bg-white text-[18px] font-bold text-[#00523f] disabled:cursor-not-allowed disabled:opacity-50">+</button>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-2.5">
                            @if ($product->status !== 'tersedia' || $product->stock < 1)
                                <button type="button" disabled title="Stok barang habis" class="col-span-2 h-[52px] cursor-not-allowed rounded-full bg-[#00523f] px-6 text-[16px] font-extrabold text-white opacity-60">Stok Habis</button>
                            @elseif (auth()->check() && (int) auth()->id() === (int) $product->seller_id)
                                <button type="button" disabled title="Penjual tidak dapat membeli barang sendiri" class="col-span-2 h-[52px] cursor-not-allowed rounded-full bg-[#00523f] px-6 text-[16px] font-extrabold text-white opacity-60">Beli Sekarang</button>
                            @else
                                <a data-product-buy-link href="{{ route('transactions.create', ['product' => $product, 'quantity' => 1]) }}" class="col-span-2 inline-flex h-[52px] items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-6 text-[16px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">Beli Sekarang</a>
                            @endif
                            @if (! $product->is_negotiable)
                                <button type="button" disabled title="Penjual tidak mengaktifkan negosiasi" class="h-12 cursor-not-allowed rounded-full border-[1.5px] border-[#cfdcd5] bg-white px-4 text-[15px] font-bold text-[#6b7a82]">Nego</button>
                            @else
                                @guest
                                    <a href="{{ route('login') }}" class="inline-flex h-12 items-center justify-center rounded-full border-[1.5px] border-[#00523f] bg-white px-4 text-[15px] font-bold text-[#00523f] transition hover:bg-[#f3f8f5]">Nego</a>
                                @else
                                    @if ((int) auth()->id() === (int) $product->seller_id)
                                        <button type="button" disabled title="Penjual tidak dapat menawar barang sendiri" class="h-12 cursor-not-allowed rounded-full border-[1.5px] border-[#cfdcd5] bg-white px-4 text-[15px] font-bold text-[#6b7a82]">Nego</button>
                                    @elseif (auth()->user()->isAdmin() || $product->status !== 'tersedia' || $product->stock < 1)
                                        <button type="button" disabled title="Negosiasi hanya tersedia untuk barang aktif" class="h-12 cursor-not-allowed rounded-full border-[1.5px] border-[#cfdcd5] bg-white px-4 text-[15px] font-bold text-[#6b7a82]">Nego</button>
                                    @else
                                        <button type="button" data-nego-open data-nego-url="{{ route('negotiations.show', $product) }}" class="h-12 cursor-pointer rounded-full border-[1.5px] border-[#00523f] bg-white px-4 text-[15px] font-bold text-[#00523f] transition hover:bg-[#f3f8f5]">Nego</button>
                                    @endif
                                @endif
                            @endif
                            @php
                                $cartIcon = '<svg class="size-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/><circle cx="10" cy="20" r="1.2" fill="currentColor"/><circle cx="18" cy="20" r="1.2" fill="currentColor"/></svg>';
                            @endphp
                            @guest
                                <a href="{{ route('login') }}" class="inline-flex h-12 w-full cursor-pointer items-center justify-center gap-1.5 rounded-full bg-[#dcefe6] px-4 text-[15px] font-bold text-[#00523f] transition hover:bg-[#cce6da]">{!! $cartIcon !!} Keranjang</a>
                            @else
                                @if ((int) auth()->id() === (int) $product->seller_id || $product->status !== 'tersedia' || $product->stock < 1)
                                    <button type="button" disabled title="{{ (int) auth()->id() === (int) $product->seller_id ? 'Tidak bisa memasukkan barang sendiri ke keranjang' : 'Stok barang habis' }}" class="inline-flex h-12 cursor-not-allowed items-center justify-center gap-1.5 rounded-full bg-[#e4eee9] px-4 text-[15px] font-bold text-[#6b7a82]">{!! $cartIcon !!} Keranjang</button>
                                @else
                                    <form method="POST" action="{{ route('cart.store') }}" data-product-cart-form>
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                                        <input type="hidden" name="quantity" value="1" data-product-cart-quantity>
                                        <button type="submit" class="inline-flex h-12 w-full cursor-pointer items-center justify-center gap-1.5 rounded-full bg-[#dcefe6] px-4 text-[15px] font-bold text-[#00523f] transition hover:bg-[#cce6da]">{!! $cartIcon !!} Keranjang</button>
                                    </form>
                                @endif
                            @endguest
                        </div>
                    </div>

                    @can('boost', $product)
                        <x-boost-row :product="$product" :modal="true" class="border border-[#e1ece6]" />
                    @endcan

                    {{-- Kartu penjual --}}
                    <section class="rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px]" aria-label="Informasi penjual">
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($product->seller)
                                <x-avatar :user="$product->seller" size="size-[52px]" text="text-[18px]" />
                            @else
                                <div class="grid size-[52px] shrink-0 place-items-center rounded-full bg-[#00523f] text-[18px] font-extrabold text-white" aria-hidden="true">{{ $sellerInitial }}</div>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-[16px] font-extrabold">{{ $sellerName }}</p>
                                <p class="mt-1 flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770]">
                                    @if ($product->seller?->campus)
                                        <span class="rounded-full bg-[#dcefe6] px-2.5 py-0.5 font-bold text-[#00523f]">{{ $product->seller->campus }}</span>
                                    @endif
                                    @if ($product->seller?->cohort)
                                        <span>Angkatan {{ $product->seller->cohort }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-2.5">
                    @php
                        $chatBlocked = auth()->check() && (auth()->user()->isAdmin() || (int) auth()->id() === (int) $product->seller_id);
                    @endphp
                    <form class="contents" method="{{ auth()->check() ? 'POST' : 'GET' }}" action="{{ auth()->check() ? route('chat.start', $product) : route('login') }}">
                        @auth
                            @csrf
                        @endauth
                        <button type="submit" @disabled($chatBlocked) @if ($chatBlocked) title="Anda tidak dapat memulai chat di sini" @endif class="inline-flex h-[46px] w-full items-center justify-center gap-2 rounded-full bg-[#00523f] px-4 text-[14px] font-bold text-white {{ $chatBlocked ? 'cursor-not-allowed opacity-60' : 'cursor-pointer hover:bg-[#006c52]' }}">
                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                            </svg>
                            Chat Sekarang
                        </button>
                    </form>
                    @if (auth()->check() && (int) auth()->id() === (int) $product->seller_id && $product->status !== 'diarsipkan')
                        <a href="{{ route('products.edit', $product) }}" class="inline-flex h-[46px] items-center justify-center rounded-full bg-[#e4eee9] px-4 text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Kelola barang</a>
                    @elseif ($product->seller)
                        <a href="{{ route('store.show', $product->seller) }}" title="Lihat profil penjual" class="inline-flex h-[46px] items-center justify-center gap-2 rounded-full bg-[#e4eee9] px-4 text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">
                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M4 20a8 8 0 0 1 16 0H4Z"/>
                            </svg>
                            Kunjungi profil
                        </a>
                    @endif
                        </div>
                    </section>
                </aside>

                {{-- Deskripsi dan detail kondisi: di bawah foto (desktop), setelah kartu beli (HP) --}}
                @php
                    $details = array_filter([
                        ['Ukuran', $product->size, 'bg-[#dcefe6]', 'text-[#00523f]'],
                        ['Lama pemakaian', $product->usage_period, 'bg-[#dcefe6]', 'text-[#00523f]'],
                        ['Kekurangan', $product->defects, 'bg-[#fff3e6]', 'text-[#8a4b0f]'],
                    ], fn ($row) => filled($row[1]));
                @endphp
                <div class="flex min-w-0 flex-col gap-4 lg:col-start-1 lg:row-start-2">
                    <section class="rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px] sm:p-6" aria-labelledby="description-title">
                        <h2 id="description-title" class="text-[19px] font-extrabold text-[#00382a] sm:text-[20px]">Deskripsi Produk</h2>
                        <p class="mt-2.5 whitespace-pre-line text-[15px] leading-[1.75] text-[#3f5249]">{{ $product->description }}</p>
                    </section>
                    @if ($details)
                        <dl class="grid gap-2.5 {{ match (count($details)) { 3 => 'sm:grid-cols-3', 2 => 'sm:grid-cols-2', default => '' } }}">
                            @foreach ($details as [$label, $value, $bg, $fg])
                                <div class="rounded-[22px] {{ $bg }} px-5 py-4">
                                    <dt class="text-[13px] font-bold {{ $fg }}">{{ $label }}</dt>
                                    <dd class="mt-1 text-[15px] font-semibold break-words">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>
            </div>

            {{-- Barang lain di kategori yang sama --}}
            <section class="mt-9" aria-labelledby="related-title">
                <div class="mb-4 flex items-end justify-between gap-3">
                    <h2 id="related-title" class="text-[20px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[22px]">Lainnya di {{ $product->category->category_name }}</h2>
                    <a href="{{ route('home', ['kategori' => $product->category_id]) }}" class="shrink-0 text-[14px] font-bold text-[#00523f] hover:underline">Lihat semua</a>
                </div>
                @if ($relatedProducts->isNotEmpty())
                    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                        @foreach ($relatedProducts as $relatedProduct)
                            <x-product-card :product="$relatedProduct" />
                        @endforeach
                    </div>
                @else
                    <p class="rounded-[24px] border-2 border-dashed border-[#cfe0d7] bg-white px-4 py-8 text-center text-[14px] text-[#5b6770]">Belum ada barang lain yang tersedia.</p>
                @endif
            </section>

            @if (auth()->check() && (int) auth()->id() !== (int) $product->seller_id && ! $hasOpenReport)
                @include('products._report-modal')
            @endif

            @can('boost', $product)
                @include('products._boost-modal')
            @endcan

            <dialog
                data-nego-dialog
                data-nego-url="{{ route('negotiations.show', $product) }}"
                data-nego-auto-open="{{ request()->query('nego') === 'open' ? 'true' : 'false' }}"
                aria-label="Nego harga produk"
                class="m-0 mt-auto max-h-[90vh] w-full max-w-none overflow-y-auto overscroll-contain rounded-t-[28px] border-0 bg-white p-0 text-[#1f2933] shadow-[0_-12px_40px_rgba(0,47,35,0.25)] backdrop:bg-[#002f23]/45 sm:m-auto sm:max-h-[88vh] sm:w-[92vw] sm:max-w-[480px] sm:rounded-[30px] sm:shadow-[0_30px_70px_rgba(0,47,35,0.35)]"
            >
                <div data-nego-dialog-content></div>
            </dialog>
        </main>

        <x-site-footer />
    </body>
</html>
