<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Keranjang Belanja — Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
    </head>
    <body class="min-h-screen bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar />
        </header>

        @php
            $checkboxClass = 'size-5 shrink-0 cursor-pointer rounded-[6px] border-2 border-[#b9cfc4] text-[#00523f] accent-[#00523f] focus:ring-[#00523f] disabled:cursor-not-allowed disabled:opacity-40';
            $stepButton = 'flex size-[34px] cursor-pointer items-center justify-center rounded-full bg-white text-[17px] font-bold text-[#00523f] transition hover:bg-[#f3f8f5] disabled:cursor-not-allowed disabled:opacity-40';
        @endphp

        <main class="mx-auto max-w-[1272px] px-4 pt-6 pb-40 sm:px-6 lg:pb-16" data-cart-page>
            <nav class="flex items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-[#1f2933]">Keranjang</span>
            </nav>

            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-[26px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[30px]">Keranjang Belanja</h1>
                    @if ($itemCount > 0)
                        <p class="mt-1 text-[14px] text-[#5b6770] sm:text-[15px]">Checkout dilakukan per penjual. Pilih barang dari satu penjual dulu.</p>
                    @endif
                </div>

                @if ($itemCount > 0)
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="flex h-11 cursor-pointer items-center gap-2.5 rounded-full bg-[#e4eee9] px-4">
                            <input type="checkbox" data-cart-select-all class="{{ $checkboxClass }}">
                            <span class="text-[14px] font-semibold">Pilih semua barang (<span data-cart-group-count>0</span>)</span>
                        </label>
                        <form method="POST" action="{{ route('cart.destroy-selected') }}" data-cart-delete-selected>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="h-11 cursor-pointer rounded-full border-[1.5px] border-[#e8c9c9] bg-white px-4 text-[14px] font-bold text-[#a12b2b] transition hover:bg-[#fdf3f3] disabled:cursor-not-allowed disabled:opacity-50" data-cart-delete-selected-button disabled>
                                Hapus yang dipilih
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            @if (session('success'))
                <p class="mt-5 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]" role="status">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="mt-5 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]" role="alert">{{ session('error') }}</p>
            @endif
            <p class="mt-5 hidden rounded-[18px] bg-[#fff3e6] px-4 py-3 text-[14px] font-medium text-[#8a4b0f]" role="status" data-cart-seller-notice>
                Checkout dilakukan per penjual. Pilihan dari penjual lain sudah dilepas.
            </p>

            @if ($itemCount === 0)
                <section class="mt-6 rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-6 py-14 text-center">
                    <p class="text-[19px] font-extrabold text-[#00382a]">Keranjangmu masih kosong</p>
                    <p class="mt-2 text-[14px] text-[#5b6770]">Temukan barang preloved dari mahasiswa kampus dan tambahkan ke keranjang.</p>
                    <a href="{{ route('home') }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-7 text-[15px] font-bold text-white shadow-[0_6px_16px_rgba(0,82,63,0.28)] transition hover:brightness-110">Cari barang</a>
                </section>
            @else
                <div class="mt-6 flex flex-col gap-6 lg:flex-row lg:items-start">
                    <div class="flex min-w-0 flex-1 flex-col gap-4">
                        @foreach ($groups as $sellerId => $groupItems)
                            @php $seller = $groupItems->first()->product->seller; @endphp
                            {{-- Kartu penjual: garis hijau otomatis muncul saat ada barangnya yang dicentang --}}
                            <section class="rounded-[24px] border border-[#e1ece6] bg-white p-4 transition has-[[data-cart-checkbox]:checked]:border-transparent has-[[data-cart-checkbox]:checked]:ring-2 has-[[data-cart-checkbox]:checked]:ring-[#00523f] sm:rounded-[28px] sm:p-5" aria-label="Barang dari {{ $seller?->name ?? 'Penjual' }}">
                                <div class="flex items-center gap-3 border-b border-[#e1ece6] px-1 pb-4">
                                    @if ($seller)
                                        <x-avatar :user="$seller" size="size-10" text="text-base" />
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate text-[16px] font-extrabold">{{ $seller?->name ?? 'Penjual' }}</p>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770]">
                                            @if ($seller?->campus)
                                                <span class="rounded-full bg-[#dcefe6] px-2.5 py-0.5 font-bold text-[#00523f]">{{ $seller->campus }}</span>
                                            @endif
                                            <span>COD di kampus</span>
                                        </p>
                                    </div>
                                </div>

                                @foreach ($groupItems as $item)
                                    @php
                                        $product = $item->product;
                                        $cover = $product->media->first();
                                        $lineTotal = $item->unit_price * $item->quantity;
                                    @endphp
                                    <article
                                        class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b border-[#eef4f1] px-1 py-4 last:border-b-0 last:pb-1"
                                        data-cart-item
                                        data-item-id="{{ $item->cart_item_id }}"
                                        data-seller-id="{{ $sellerId }}"
                                        data-unit-price="{{ $item->unit_price }}"
                                        data-quantity="{{ $item->quantity }}"
                                    >
                                        <div class="flex min-w-0 flex-[1_1_260px] items-center gap-3 sm:gap-4">
                                            <input
                                                type="checkbox"
                                                value="{{ $item->cart_item_id }}"
                                                aria-label="Pilih {{ $product->product_name }}"
                                                data-cart-checkbox
                                                @disabled(! $item->is_available)
                                                class="{{ $checkboxClass }}"
                                            >
                                            <a href="{{ route('products.show', $product) }}" class="size-[76px] shrink-0 overflow-hidden rounded-[18px] bg-[#e4eee9] sm:size-[84px]">
                                                @if ($cover)
                                                    <img src="{{ $cover->small_url }}" alt="{{ $product->product_name }}" class="size-full object-cover">
                                                @else
                                                    <span class="flex size-full items-center justify-center text-[12px] font-medium text-[#5b6770]">Foto</span>
                                                @endif
                                            </a>
                                            <div class="flex min-w-0 flex-1 flex-col items-start gap-1">
                                                <a href="{{ route('products.show', $product) }}" class="line-clamp-2 text-[15px] font-bold text-[#1f2933] hover:text-[#00523f]">{{ $product->product_name }}</a>
                                                <p class="text-[15px] font-semibold text-[#3f5249]">
                                                    Rp{{ number_format($item->unit_price, 0, ',', '.') }}
                                                    @if ($item->unit_price < (int) $product->price)
                                                        <span class="ml-1 text-[13px] font-normal text-[#6b7a82] line-through">Rp{{ number_format((int) $product->price, 0, ',', '.') }}</span>
                                                    @endif
                                                    <span class="text-[13px] font-normal text-[#6b7a82]">/ unit</span>
                                                </p>
                                                @if ($item->agreed_offer)
                                                    <p class="text-[12px] font-semibold text-[#00523f]">Harga nego untuk {{ $item->agreed_offer->quantity }} unit</p>
                                                @endif
                                                @unless ($item->is_available)
                                                    <span class="rounded-full bg-[#fdecec] px-2.5 py-0.5 text-[12px] font-bold text-[#9b3434]">
                                                        {{ match (true) {
                                                            ! $product->seller?->is_active => 'Penjual tidak aktif',
                                                            $product->status === 'diarsipkan' => 'Sudah tidak dijual',
                                                            $product->status !== 'tersedia' || $product->stock < 1 => 'Stok habis / sudah terjual',
                                                            default => 'Melebihi stok ('.$product->stock.' unit)',
                                                        } }}
                                                    </span>
                                                @endunless
                                            </div>
                                        </div>

                                        <div class="ml-8 flex flex-1 items-center justify-between gap-3 sm:ml-0 sm:flex-none sm:justify-end sm:gap-4">
                                            <div class="flex items-center gap-1 rounded-full bg-[#e4eee9] p-1">
                                                <form method="POST" action="{{ route('cart.update', $item) }}" data-cart-qty-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" name="quantity" value="{{ $item->quantity - 1 }}" data-cart-qty-step="-1" aria-label="Kurangi jumlah" @disabled($item->quantity <= 1) class="{{ $stepButton }}">−</button>
                                                </form>
                                                <span class="min-w-7 text-center text-[15px] font-extrabold" data-cart-qty>{{ $item->quantity }}</span>
                                                <form method="POST" action="{{ route('cart.update', $item) }}" data-cart-qty-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" name="quantity" value="{{ $item->quantity + 1 }}" data-cart-qty-step="1" data-stock="{{ $product->stock }}" aria-label="Tambah jumlah" @disabled($item->quantity >= $product->stock) class="{{ $stepButton }}">+</button>
                                                </form>
                                            </div>

                                            <p class="min-w-[112px] text-right text-[17px] font-extrabold text-[#00523f]" data-cart-line-total>Rp{{ number_format($lineTotal, 0, ',', '.') }}</p>

                                            <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Hapus {{ $product->product_name }} dari keranjang" title="Hapus" class="flex size-11 cursor-pointer items-center justify-center rounded-full text-[#a12b2b] transition hover:bg-[#fdecec]">
                                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                        <path d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </article>
                                @endforeach
                            </section>
                        @endforeach
                    </div>

                    {{-- Ringkasan: kartu samping di desktop, bar bawah di HP (satu elemen, dipakai cart.js) --}}
                    <form method="GET" action="{{ route('cart.checkout') }}" data-cart-checkout-form aria-label="Ringkasan belanja" class="fixed inset-x-0 bottom-0 z-30 rounded-t-[24px] bg-white px-4 py-4 shadow-[0_-8px_24px_rgba(0,47,35,0.12)] sm:px-6 lg:sticky lg:top-6 lg:w-[340px] lg:shrink-0 lg:rounded-[28px] lg:p-6 lg:shadow-[0_10px_28px_rgba(0,47,35,0.06)]">
                        <h2 class="hidden text-[18px] font-extrabold text-[#00382a] lg:block">Ringkasan</h2>
                        <div class="flex items-center justify-between gap-4 lg:mt-4 lg:block">
                            <div class="min-w-0">
                                <p class="text-[13px] text-[#5b6770] lg:flex lg:justify-between lg:text-[14px]">
                                    <span class="hidden lg:inline">Barang dipilih</span>
                                    <span data-cart-selected-summary class="font-semibold text-[#1f2933]">0 produk dipilih (0 unit)</span>
                                </p>
                                <p class="mt-0.5 flex items-baseline justify-between gap-3 lg:mt-4 lg:border-t lg:border-[#e1ece6] lg:pt-4">
                                    <span class="hidden text-[15px] font-bold lg:inline">Total</span>
                                    <span class="text-[22px] font-extrabold text-[#00523f] lg:text-[26px]" data-cart-total>Rp0</span>
                                </p>
                            </div>
                            <button type="submit" data-cart-checkout-button disabled class="h-12 shrink-0 cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-6 text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none lg:mt-5 lg:h-[52px] lg:w-full lg:text-[16px]">Checkout Sekarang</button>
                        </div>
                        <p class="mt-4 hidden rounded-[16px] bg-[#dcefe6] px-4 py-3 text-[13px] leading-relaxed text-[#00382a] lg:block">Barang dari penjual lain dicheckout terpisah, karena tiap penjual punya titik COD sendiri.</p>
                    </form>
                </div>
            @endif
        </main>
    </body>
</html>
