<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Jelajahi barang preloved mahasiswa UNSIKA dan UBP di Seklov.">
        <title>Seklov — Marketplace Preloved Mahasiswa</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>@view-transition { navigation: auto; }</style>
    </head>
    <body class="m-0 flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar :search="$search" :filters="$activeFilters" />
        </header>

        <main class="mx-auto w-full flex-1 max-w-[1320px] px-4 pb-16 pt-6 sm:px-6 sm:pt-8">
            {{-- Hero: gradasi dan pola titik sama dengan halaman login --}}
            <section class="relative overflow-hidden rounded-[26px] text-white shadow-[0_12px_32px_rgba(0,47,35,0.16)] sm:rounded-[32px]"
                style="background:
                    radial-gradient(circle at 12% 12%, rgba(159, 225, 203, 0.40), transparent 40%),
                    radial-gradient(circle at 90% 92%, rgba(20, 214, 160, 0.55), transparent 48%),
                    linear-gradient(135deg, #002f23 0%, #00523f 50%, #0b8f6c 100%);">
                <div class="pointer-events-none absolute inset-0 [background-image:radial-gradient(rgba(255,255,255,0.10)_1px,transparent_1px)] [background-size:18px_18px]" aria-hidden="true"></div>
                <div class="relative flex flex-col gap-2 px-[22px] pt-[26px] sm:px-10 sm:pt-10 lg:flex-row lg:items-end lg:px-12 lg:pt-12">
                    <div class="lg:flex-1 lg:pb-12">
                        <h1 class="max-w-[560px] text-[30px] leading-[1.12] font-extrabold tracking-[-0.03em] sm:text-[40px] lg:text-[48px] lg:leading-[1.08]">Dari Mahasiswa Untuk Mahasiswa!</h1>
                        <p class="mt-3 max-w-[470px] text-[15px] leading-relaxed text-white/88 sm:mt-4 sm:text-[17px]">Transaksi aman bisa COD di Kampus.</p>
                        <div class="mt-5 flex gap-2 sm:mt-7 sm:gap-3">
                            <x-sell-button label="Mulai Jual" class="inline-flex h-12 flex-1 items-center justify-center rounded-full bg-[#f3f8f5] px-6 text-[15px] font-bold text-[#00382a] shadow-[0_8px_20px_rgba(0,30,22,0.25)] transition hover:bg-white sm:h-[50px] sm:flex-none sm:px-[26px]" />
                            <a href="{{ route('wishlist.index') }}" class="inline-flex h-12 flex-1 items-center justify-center rounded-full border-[1.5px] border-white/45 px-6 text-[15px] font-semibold text-white transition hover:bg-white/10 sm:h-[50px] sm:flex-none">Lihat wishlist</a>
                        </div>
                        <div class="mt-5 flex flex-wrap gap-1.5 sm:mt-7 sm:gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/14 px-3 py-1.5 text-[12px] sm:text-[13px]">
                                <x-auth.icon name="map-pin" class="size-4 text-[#b7f0dc]" />
                                COD di kampus
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/14 px-3 py-1.5 text-[12px] sm:text-[13px]">
                                <x-auth.icon name="message" class="size-4 text-[#b7f0dc]" />
                                Nego langsung
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/14 px-3 py-1.5 text-[12px] sm:text-[13px]">
                                <x-auth.icon name="school" class="size-4 text-[#b7f0dc]" />
                                Khusus mahasiswa
                            </span>
                        </div>
                    </div>
                    <img
                        src="{{ asset('images/karakter-mahasiswa.png') }}"
                        alt="Dua mahasiswa berbagi buku"
                        class="relative -mr-1.5 ml-auto block h-auto w-[230px] sm:w-[320px] lg:mr-0 lg:w-[420px]"
                    >
                </div>
            </section>

            @php
                $pillBase = 'flex h-11 shrink-0 cursor-pointer select-none list-none items-center gap-1.5 whitespace-nowrap rounded-full px-4 text-[14px] transition [&::-webkit-details-marker]:hidden';
                $pillIdle = 'bg-[#e4eee9] font-medium text-[#1f2933] hover:bg-[#d6e6de]';
                $pillActive = 'bg-[#00523f] font-semibold text-white';
                $panelBase = 'absolute left-0 top-full z-30 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-[20px] border border-[#e1ece6] bg-[#f3f8f5] p-2 shadow-[0_16px_36px_rgba(0,30,22,0.18)]';
                $rowBase = 'group flex min-h-11 cursor-pointer items-center justify-between rounded-[14px] px-3 py-2.5 text-[14px] text-[#1f2933] transition hover:bg-[#e4eee9] has-[:checked]:bg-[#dcefe6] has-[:checked]:font-semibold has-[:checked]:text-[#00523f]';

                $filterMenus = [
                    [
                        'name' => 'kategori',
                        'label' => 'Kategori',
                        'all' => 'Semua kategori',
                        'selected' => $selectedCategory,
                        'options' => $categories->mapWithKeys(fn ($category) => [(string) $category->category_id => $category->category_name])->all(),
                    ],
                    [
                        'name' => 'kondisi',
                        'label' => 'Kondisi',
                        'all' => 'Semua kondisi',
                        'selected' => $selectedCondition,
                        'options' => collect($conditions)->mapWithKeys(fn ($condition) => [$condition => $condition])->all(),
                    ],
                    [
                        'name' => 'nego',
                        'label' => 'Nego',
                        'all' => 'Semua',
                        'selected' => $selectedNego,
                        'options' => ['ya' => 'Bisa nego', 'tidak' => 'Tidak bisa nego'],
                    ],
                ];

                $hasPrice = $minPrice !== '' || $maxPrice !== '';
                $priceLabel = $hasPrice
                    ? 'Harga: '.($minPrice !== '' ? number_format((int) $minPrice, 0, ',', '.') : '0').' – '.($maxPrice !== '' ? number_format((int) $maxPrice, 0, ',', '.') : '∞')
                    : 'Harga';
            @endphp

            <section id="filter-barang" class="mt-5 scroll-mt-4 sm:mt-7" aria-label="Filter barang">
                <form method="GET" action="{{ route('home') }}#filter-barang" onchange="if (event.target.type === 'radio') this.submit()" class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                    @if ($search !== '')
                        <input type="hidden" name="q" value="{{ $search }}">
                    @endif

                    @foreach ($filterMenus as $menu)
                        @php
                            $selectedLabel = $menu['selected'] !== '' ? ($menu['options'][$menu['selected']] ?? null) : null;
                        @endphp
                        <details name="filter-menu" class="relative">
                            <summary class="{{ $pillBase }} {{ $selectedLabel ? $pillActive : $pillIdle }}">
                                <span>{{ $selectedLabel ? $menu['label'].': '.$selectedLabel : $menu['label'] }}</span>
                                <svg class="size-3.5 opacity-70" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg>
                            </summary>
                            <div class="{{ $panelBase }}">
                                <div class="max-h-60 overflow-y-auto">
                                    <label class="{{ $rowBase }}">
                                        <input type="radio" name="{{ $menu['name'] }}" value="" class="sr-only" @checked($menu['selected'] === '')>
                                        <span>{{ $menu['all'] }}</span>
                                    </label>
                                    @foreach ($menu['options'] as $value => $optionLabel)
                                        <label class="{{ $rowBase }}">
                                            <input type="radio" name="{{ $menu['name'] }}" value="{{ $value }}" class="sr-only" @checked($menu['selected'] === (string) $value)>
                                            <span>{{ $optionLabel }}</span>
                                            <svg class="hidden size-4 group-has-[:checked]:block" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 12 5 5 9-10" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </details>
                    @endforeach

                    <details name="filter-menu" class="relative" @if ($hasPrice) open @endif>
                        <summary class="{{ $pillBase }} {{ $hasPrice ? $pillActive : $pillIdle }}">
                            <span>{{ $priceLabel }}</span>
                            <svg class="size-3.5 opacity-70" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg>
                        </summary>
                        <div class="{{ $panelBase }} left-1/2 w-72 -translate-x-1/2 p-4 sm:left-0 sm:translate-x-0">
                            <p class="text-[14px] font-bold text-[#00382a]">Rentang harga</p>
                            <div class="mt-3 grid grid-cols-2 gap-3">
                                <div>
                                    <label for="harga_min" class="text-[13px] font-medium text-[#5b6770]">Harga minimum</label>
                                    <div class="mt-1 flex h-11 items-center overflow-hidden rounded-full border-2 border-transparent bg-[#e4eee9] transition focus-within:border-[#00523f] focus-within:bg-white">
                                        <span class="flex h-full items-center pl-3.5 pr-1 text-[14px] font-medium text-[#5b6770]">Rp</span>
                                        <input id="harga_min" type="number" name="harga_min" min="0" inputmode="numeric" value="{{ $minPrice }}" placeholder="0" class="h-full w-full min-w-0 border-0 bg-transparent px-2.5 text-[14px] text-[#1f2933] outline-none placeholder:text-[#6b7a82] focus:ring-0">
                                    </div>
                                </div>
                                <div>
                                    <label for="harga_max" class="text-[13px] font-medium text-[#5b6770]">Harga maksimum</label>
                                    <div class="mt-1 flex h-11 items-center overflow-hidden rounded-full border-2 border-transparent bg-[#e4eee9] transition focus-within:border-[#00523f] focus-within:bg-white">
                                        <span class="flex h-full items-center pl-3.5 pr-1 text-[14px] font-medium text-[#5b6770]">Rp</span>
                                        <input id="harga_max" type="number" name="harga_max" min="0" inputmode="numeric" value="{{ $maxPrice }}" placeholder="Bebas" class="h-full w-full min-w-0 border-0 bg-transparent px-2.5 text-[14px] text-[#1f2933] outline-none placeholder:text-[#6b7a82] focus:ring-0">
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 flex items-center gap-3">
                                <button type="submit" class="h-11 flex-1 cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[14px] font-bold text-white transition hover:brightness-110">Terapkan</button>
                                @if ($hasPrice)
                                    <a href="{{ route('home', array_filter(array_merge(['q' => $search], \Illuminate\Support\Arr::except($activeFilters, ['harga_min', 'harga_max'])))) }}" class="inline-flex min-h-11 items-center text-[14px] font-semibold text-[#5b6770] hover:text-[#00523f]">Hapus</a>
                                @endif
                            </div>
                        </div>
                    </details>

                    @if ($activeFilters !== [])
                        <a href="{{ route('home', array_filter(['q' => $search])) }}" class="inline-flex min-h-11 items-center px-1.5 text-[14px] font-semibold text-[#00523f] hover:underline">Reset filter</a>
                    @endif

                    <x-sell-button label="+ Mulai Jual" class="ml-auto hidden h-11 items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-5 text-[14px] font-bold text-white shadow-[0_6px_16px_rgba(0,82,63,0.25)] transition hover:brightness-110 sm:inline-flex" />
                </form>
            </section>

            <section class="mt-7 sm:mt-9">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="text-[21px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[26px]">Barang terbaru</h2>
                    <p class="text-[13px] text-[#5b6770] sm:text-[14px]">{{ $products->total() }} barang</p>
                </div>

                @if ($products->isNotEmpty())
                    <div class="grid grid-cols-2 gap-3 sm:gap-[18px] md:grid-cols-3 lg:grid-cols-4">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div class="mt-8">
                        {{ $products->links() }}
                    </div>
                @else
                    <div class="rounded-[24px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-12 text-center">
                        <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada barang yang cocok</h3>
                        <p class="mt-2 text-[14px] text-[#5b6770]">Coba ubah kata pencarian atau filter.</p>
                        <a href="{{ route('home') }}" class="mt-5 inline-flex h-11 items-center rounded-full bg-[#00523f] px-5 text-[14px] font-bold text-white transition hover:bg-[#006c52]">Lihat semua barang</a>
                    </div>
                @endif
            </section>

            {{-- Ajakan wishlist (menggantikan banner gambar) --}}
            <section class="mt-8 flex flex-col gap-4 rounded-[24px] bg-[#dcefe6] p-[22px] sm:mt-10 sm:flex-row sm:items-center sm:justify-between sm:rounded-[28px] sm:px-8 sm:py-7" aria-labelledby="wishlist-cta-title">
                <div class="max-w-[560px]">
                    <h2 id="wishlist-cta-title" class="text-[19px] leading-tight font-extrabold text-[#00382a] sm:text-[22px]">Barang yang kamu cari belum ada?</h2>
                    <p class="mt-1.5 text-[14px] leading-relaxed text-[#3f5249] sm:text-[15px]">Tulis di wishlist. Mahasiswa yang punya barangnya bisa langsung menawarkan ke kamu.</p>
                </div>
                <a href="{{ route('wishlist.index') }}" class="inline-flex h-12 shrink-0 items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-[26px] text-[15px] font-bold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110 sm:h-[50px]">Tulis wishlist</a>
            </section>
        </main>

        <footer class="bg-[#002f23] px-5 py-7 text-white sm:px-8 sm:py-9">
            <div class="mx-auto flex max-w-[1320px] flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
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
        <a href="{{ auth()->check() ? route('chat.index') : route('login') }}" title="Pesan" aria-label="Buka pesan" class="fixed bottom-5 right-5 z-40 flex size-14 items-center justify-center rounded-full bg-linear-to-br from-[#00523f] to-[#0b8f6c] text-white shadow-[0_10px_24px_rgba(0,47,35,0.35)] ring-4 ring-[#f3f8f5] transition hover:brightness-110 sm:bottom-6 sm:right-6">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
            </svg>
        </a>
    </body>
</html>
