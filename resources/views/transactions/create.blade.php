<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Checkout COD — Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar detail />
        </header>

        @php
            $photos = $product?->media?->where('media_type', 'foto')->values() ?? collect();
            $cover = $photos->first();
            $checkoutItemName = $product?->product_name ?? $wishlistDeal?->offered_item_name;
            $checkoutSellerName = $product?->seller?->name ?? ($seller ?? null)?->name;
            $checkoutSellerCampus = $product?->seller?->campus ?? ($seller ?? null)?->campus;
            $checkoutSeller = $product?->seller ?? ($seller ?? null);
            $card = 'rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px] sm:p-6';
            $cardTitle = 'flex items-center gap-2.5 text-[18px] font-extrabold text-[#00382a]';
            $step = 'flex size-8 shrink-0 items-center justify-center rounded-full bg-[#dcefe6] text-[14px] font-extrabold text-[#00523f]';
            $campusOn = 'flex-1 cursor-pointer rounded-full bg-[#00523f] py-2.5 text-center text-[15px] font-bold text-white shadow-[0_6px_16px_rgba(0,82,63,0.25)] transition';
            $campusOff = 'flex-1 cursor-pointer rounded-full py-2.5 text-center text-[15px] font-bold text-[#3f5249] transition hover:bg-white/60';
        @endphp

        <main class="mx-auto w-full flex-1 max-w-[1184px] px-4 pb-16 pt-6 sm:px-6">
            <nav class="flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
                <span aria-hidden="true">›</span>
                @if ($product)
                    <a href="{{ route('products.show', $product) }}" class="font-medium text-[#00523f] hover:underline">{{ $product->product_name }}</a>
                @else
                    <a href="{{ route('chat.show', $wishlistDeal->conversation_id) }}" class="font-medium text-[#00523f] hover:underline">{{ $checkoutItemName }}</a>
                @endif
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-[#1f2933]">Checkout COD</span>
            </nav>
            <h1 class="mt-3 mb-5 text-[26px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[30px]">Checkout COD</h1>

            @if ($errors->any())
                <div class="mb-6 rounded-[18px] bg-[#fdecec] p-4 text-[14px] font-medium text-[#9b3434]" role="alert">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('transactions.store') }}"
                data-checkout-form
                data-unit-price="{{ $unitPrice }}"
                data-stock-max="{{ $product?->stock ?? 1 }}"
                class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-6"
            >
                @csrf
                @if ($product)
                    <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                @endif
                <input type="hidden" name="negotiation_id" value="{{ $wishlistDeal?->negotiation_id ?? request('negotiation_id', $agreedOffer?->negotiation_id) }}">
                <input type="hidden" name="campus" id="selected_campus" value="{{ $defaultCampus }}">

                {{-- Kolom Kiri: Form Detail COD --}}
                <div class="space-y-4 sm:space-y-5">
                    {{-- 1. Lokasi COD Kampus --}}
                    <section class="{{ $card }}" aria-labelledby="heading-lokasi-cod">
                        <h2 id="heading-lokasi-cod" class="{{ $cardTitle }}">
                            <span class="{{ $step }}">1</span>
                            Pilih Lokasi COD Kampus
                        </h2>

                        {{-- Toggle Pilihan Kampus (UNSIKA / UBP) --}}
                        <div class="mt-4 flex gap-1 rounded-full bg-[#e4eee9] p-1.5" role="group" aria-label="Kampus">
                            <button
                                type="button"
                                data-campus-btn="UNSIKA"
                                data-active-class="{{ $campusOn }}"
                                data-inactive-class="{{ $campusOff }}"
                                aria-pressed="{{ $defaultCampus === 'UNSIKA' ? 'true' : 'false' }}"
                                class="{{ $defaultCampus === 'UNSIKA' ? $campusOn : $campusOff }}"
                            >
                                UNSIKA
                            </button>
                            <button
                                type="button"
                                data-campus-btn="UBP"
                                data-active-class="{{ $campusOn }}"
                                data-inactive-class="{{ $campusOff }}"
                                aria-pressed="{{ $defaultCampus === 'UBP' ? 'true' : 'false' }}"
                                class="{{ $defaultCampus === 'UBP' ? $campusOn : $campusOff }}"
                            >
                                UBP
                            </button>
                        </div>

                        {{-- Titik Temu Spesifik --}}
                        <div class="mt-4">
                            <label for="meeting_point_id" class="block text-[14px] font-bold text-[#1f2933]">
                                Titik Temu Spesifik
                            </label>
                            <div class="relative mt-2">
                                <select
                                    id="meeting_point_id"
                                    name="meeting_point_id"
                                    required
                                    class="h-12 w-full cursor-pointer appearance-none rounded-full border-2 border-transparent bg-[#e4eee9] px-5 pr-11 text-[15px] font-medium text-[#1f2933] outline-none transition focus:border-[#00523f] focus:bg-white"
                                >
                                    @foreach ($unsikaPoints as $point)
                                        <option
                                            value="{{ $point->meeting_point_id }}"
                                            data-campus="UNSIKA"
                                            {{ old('meeting_point_id') == $point->meeting_point_id ? 'selected' : ($defaultCampus === 'UNSIKA' && $loop->first ? 'selected' : '') }}
                                        >
                                            {{ $point->point_name }}
                                        </option>
                                    @endforeach

                                    @foreach ($ubpPoints as $point)
                                        <option
                                            value="{{ $point->meeting_point_id }}"
                                            data-campus="UBP"
                                            {{ old('meeting_point_id') == $point->meeting_point_id ? 'selected' : ($defaultCampus === 'UBP' && $loop->first ? 'selected' : '') }}
                                        >
                                            {{ $point->point_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4 text-[#00523f]">
                                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Pesan / Catatan untuk Penjual --}}
                    <section class="{{ $card }}" aria-labelledby="heading-catatan">
                        <h2 id="heading-catatan" class="text-[18px] font-extrabold text-[#00382a]">
                            Pesan / Catatan untuk Penjual
                            <span class="ml-1 text-[13px] font-semibold whitespace-nowrap text-[#5b6770]">(opsional)</span>
                        </h2>
                        <div class="mt-3">
                            <textarea
                                id="buyer_notes"
                                name="buyer_notes"
                                rows="3"
                                placeholder="Contoh: Ketemu jam 13.00 WIB setelah kelas..."
                                class="w-full rounded-[20px] border-2 border-transparent bg-[#e4eee9] px-4 py-3.5 text-[15px] text-[#1f2933] outline-none transition placeholder:text-[#6b7a82] focus:border-[#00523f] focus:bg-white"
                            >{{ old('buyer_notes') }}</textarea>
                        </div>
                    </section>

                    {{-- Produk Dipesan --}}
                    <section class="{{ $card }}" aria-labelledby="heading-produk-dipesan">
                        <h2 id="heading-produk-dipesan" class="{{ $cardTitle }}">
                            Produk Dipesan
                        </h2>

                        <div class="mt-4">
                            {{-- Header Tabel --}}
                            <div class="hidden border-b border-[#e1ece6] pb-2.5 text-[13px] font-semibold text-[#5b6770] sm:grid sm:grid-cols-[minmax(0,1.8fr)_120px_100px_120px] sm:items-center">
                                <span>Produk Dipesan</span>
                                <span class="text-center">Harga Satuan</span>
                                <span class="text-center">Jumlah</span>
                                <span class="text-right">Subtotal</span>
                            </div>

                            {{-- Baris Produk --}}
                            <div class="flex flex-col gap-4 pt-3 sm:grid sm:grid-cols-[minmax(0,1.8fr)_120px_100px_120px] sm:items-center">
                                {{-- Thumbnail & Judul --}}
                                <div class="flex items-center gap-3">
                                    <div class="size-16 shrink-0 overflow-hidden rounded-[16px] bg-[#e4eee9]">
                                        @if ($cover)
                                            <img
                                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover->media_url) }}"
                                                alt="{{ $checkoutItemName }}"
                                                class="size-full object-cover"
                                            >
                                        @else
                                            <div class="flex size-full items-center justify-center text-[12px] font-medium text-[#5b6770]">
                                                {{ $product ? 'Foto' : 'Wishlist' }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="line-clamp-2 text-[15px] font-bold text-[#1f2933]">
                                            {{ $checkoutItemName }}
                                        </h3>
                                        <p class="mt-0.5 text-[13px] text-[#5b6770]">
                                            Penjual: <x-profile-link :user="$checkoutSeller">{{ $checkoutSellerName }}</x-profile-link> ({{ $checkoutSellerCampus ?? 'Kampus' }})
                                        </p>
                                        @if ($product)
                                            <p class="mt-0.5 text-[13px] text-[#5b6770]">Stok tersedia: {{ $product->stock }} unit</p>
                                        @else
                                            <p class="mt-0.5 text-[13px] text-[#5b6770]">Barang baru untuk memenuhi wishlist</p>
                                        @endif
                                    </div>
                                </div>

                                {{-- Harga Satuan --}}
                                <div class="text-[14px] text-[#1f2933] sm:text-center">
                                    <span class="text-[#5b6770] sm:hidden">Harga: </span>
                                    Rp{{ number_format($unitPrice, 0, ',', '.') }}
                                </div>

                                {{-- Jumlah (Interactive Stepper) --}}
                                @if ($product)
                                    <div class="flex items-center sm:justify-center">
                                        <div class="inline-flex items-center gap-1 rounded-full bg-[#e4eee9] p-1">
                                        <button
                                            type="button"
                                            data-qty-minus
                                            aria-label="Kurangi jumlah"
                                            class="grid size-8 cursor-pointer place-items-center rounded-full bg-white text-[16px] font-bold text-[#00523f] transition hover:bg-[#f3f8f5]"
                                        >−</button>
                                        <input
                                            type="number"
                                            name="quantity"
                                            value="{{ old('quantity', $defaultQuantity) }}"
                                            min="1"
                                            max="{{ $product->stock }}"
                                            data-qty-input
                                            aria-label="Jumlah produk"
                                            class="h-8 w-10 border-0 bg-transparent p-0 text-center text-[15px] font-extrabold text-[#1f2933] outline-none focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                        >
                                        <button
                                            type="button"
                                            data-qty-plus
                                            aria-label="Tambah jumlah"
                                            class="grid size-8 cursor-pointer place-items-center rounded-full bg-white text-[16px] font-bold text-[#00523f] transition hover:bg-[#f3f8f5]"
                                        >+</button>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-center sm:justify-center">
                                        <input type="hidden" name="quantity" value="1">
                                        <span class="px-3 text-[15px] font-extrabold">1</span>
                                    </div>
                                @endif

                                {{-- Subtotal --}}
                                <div class="text-[16px] font-extrabold text-[#00523f] sm:text-right">
                                    <span class="font-normal text-[#5b6770] sm:hidden">Subtotal: </span>
                                    <span data-item-subtotal>Rp{{ number_format($subtotal, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    </section>
                    @error('quantity')
                        <p class="rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]" role="alert">{{ $message }}</p>
                    @enderror

                    {{-- 2. Metode Pembayaran --}}
                    <section class="{{ $card }}" aria-labelledby="heading-metode-bayar">
                        <h2 id="heading-metode-bayar" class="{{ $cardTitle }}">
                            <span class="{{ $step }}">2</span>
                            Metode Pembayaran
                        </h2>

                        <div class="mt-4 flex items-center gap-3.5 rounded-[20px] border-2 border-[#00523f] bg-[#f3f8f5] p-4">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-[#00523f] text-white">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="20" height="12" x="2" y="6" rx="2"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                    <path d="M6 12h.01M18 12h.01"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="block text-[15px] font-extrabold leading-tight">COD (Cash On Delivery)</span>
                                <span class="mt-0.5 block text-[13px] text-[#5b6770]">Bayar tunai saat ketemu penjual di titik COD kampus.</span>
                            </div>
                            <svg class="size-6 shrink-0 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="m7.5 12.5 3 3 6-6.5" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                    </section>
                </div>

                {{-- Kolom Kanan: Ringkasan Pembayaran (Sticky) --}}
                <aside class="lg:sticky lg:top-6">
                    <div class="rounded-[24px] bg-white p-5 shadow-[0_10px_28px_rgba(0,47,35,0.06)] sm:rounded-[28px] sm:p-6">
                        <h2 class="text-[18px] font-extrabold text-[#00382a]">
                            Ringkasan Pembayaran
                        </h2>

                        <div class="mt-5 space-y-3 text-[14px]">
                            <div class="flex items-center justify-between text-[#5b6770]">
                                <span>Subtotal Produk</span>
                                <span data-summary-subtotal class="font-bold text-[#1f2933]">
                                    Rp{{ number_format($subtotal, 0, ',', '.') }}
                                </span>
                            </div>

                        </div>

                        <div class="my-4 border-t border-[#e1ece6]"></div>

                        <div class="flex items-center justify-between">
                            <span class="text-[15px] font-bold">Total Bayar</span>
                            <span data-summary-total class="text-[26px] font-extrabold text-[#00523f]">
                                Rp{{ number_format($totalPrice, 0, ',', '.') }}
                            </span>
                        </div>


                        {{-- Tombol Submit --}}
                        <button
                            type="submit"
                            class="mt-5 h-[52px] w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110"
                        >
                            Bayar &amp; Buat Pesanan
                        </button>
                        <p class="mt-4 rounded-[16px] bg-[#dcefe6] px-4 py-3 text-[13px] leading-relaxed text-[#00382a]">Pesanan langsung dikirim ke penjual. Pembayaran dilakukan saat COD di titik temu yang kamu pilih.</p>
                    </div>
                </aside>
            </form>
        </main>

        <footer class="bg-[#002f23] px-5 py-7 text-white sm:px-8">
            <div class="mx-auto flex max-w-[1184px] flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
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
