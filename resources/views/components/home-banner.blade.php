{{-- Banner Beranda: tiga slide, geser otomatis dan manual (resources/js/home-banner.js). --}}
@php
    $slide = 'relative h-[376px] w-full shrink-0 snap-start snap-always overflow-hidden px-[22px] pt-6 sm:h-[340px] sm:px-10 sm:pt-9 lg:flex lg:h-[300px] lg:items-center lg:gap-6 lg:py-0 lg:pb-[34px] lg:pl-[92px] lg:pr-[110px]';
    $title = 'text-[25px] leading-[1.12] font-extrabold tracking-[-0.025em] text-balance sm:text-[32px] xl:text-[36px]';
    $text = 'mt-2.5 max-w-[440px] text-[14px] leading-normal text-[#dcefe6] sm:text-[16px]';
    $button = 'inline-flex h-11 items-center justify-center rounded-full px-[18px] text-[14px] font-bold whitespace-nowrap focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-[#f5c842] sm:h-[46px] sm:px-6 sm:text-[15px]';
    $primary = $button.' bg-[#f3f8f5] text-[#00382a] hover:bg-white';
    $arrow = 'absolute top-[128px] hidden size-11 cursor-pointer place-items-center rounded-full bg-white/16 text-white transition hover:bg-white/28 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-[#f5c842] lg:grid';
    $note = 'absolute w-44 rounded-[14px] bg-white px-4 py-3.5 text-[#1f2933] shadow-[0_10px_24px_rgba(0,30,22,0.25)]';
@endphp

<section data-banner class="relative overflow-hidden rounded-[26px] bg-[linear-gradient(115deg,#003d2e_0%,#00523f_45%,#0b8f6c_100%)] text-white shadow-[0_12px_32px_rgba(0,47,35,0.16)] sm:rounded-[28px]" aria-roledescription="carousel" aria-label="Sorotan Seklov">
    <div data-banner-track class="flex cursor-grab snap-x snap-mandatory overflow-x-auto overflow-y-hidden overscroll-x-contain select-none [scrollbar-width:none] active:cursor-grabbing [&::-webkit-scrollbar]:hidden">
        <div data-banner-slide data-aktif class="{{ $slide }}" role="group" aria-roledescription="slide" aria-label="1 dari 3">
            <div class="relative z-10 lg:max-w-[450px] lg:flex-1 xl:max-w-[600px]">
                <h1 class="{{ $title }}">Marketplace preloved mahasiswa UNSIKA dan UBP Karawang</h1>
                <p class="{{ $text }}">Jual beli barang bekas, nego langsung, lalu COD di titik temu kampus.</p>
                <div class="mt-[18px] flex gap-2.5">
                    <x-sell-button label="Mulai Jual" :class="$primary" />
                    <a href="{{ route('wishlist.index') }}" class="{{ $button }} border-[1.5px] border-white/50 hover:bg-white/10">Lihat wishlist</a>
                </div>
            </div>
            <img data-banner-gambar src="{{ asset('images/karakter-mahasiswa.png') }}" alt="Dua mahasiswa berbagi buku" width="544" height="459" draggable="false" fetchpriority="high"
                class="absolute right-2.5 bottom-0 h-auto w-[182px] max-[359px]:w-[120px] sm:right-10 sm:w-[260px] lg:right-[100px] lg:w-[290px] xl:right-[110px] xl:w-[326px]">
        </div>

        <div data-banner-slide class="{{ $slide }}" role="group" aria-roledescription="slide" aria-label="2 dari 3">
            <div class="relative z-10 lg:max-w-[450px] lg:flex-1 xl:max-w-[600px]">
                <h2 class="{{ $title }}">Barang yang kamu cari belum ada?</h2>
                <p class="{{ $text }}">Tulis di wishlist. Mahasiswa yang punya barangnya bisa langsung menawarkan ke kamu.</p>
                <a href="{{ route('wishlist.index') }}" class="{{ $primary }} mt-[18px]">Tulis wishlist</a>
            </div>
            <div data-banner-gambar aria-hidden="true" class="absolute right-3 bottom-3 h-[170px] w-[340px] origin-bottom-right scale-[0.6] sm:right-10 sm:bottom-8 sm:scale-[0.8] lg:right-[100px] lg:bottom-[62px] lg:scale-[0.85] xl:right-[110px] xl:bottom-[52px] xl:scale-[1.1]">
                <div class="{{ $note }} top-2 left-0 -rotate-7">
                    <p class="text-[13px] font-semibold text-[#5b6770]">Dicari</p>
                    <p class="text-[16px] leading-tight font-extrabold text-[#00382a]">Kalkulator ilmiah</p>
                    <p class="mt-1.5 text-[13px] text-[#3f5249]">Maks. Rp 120.000</p>
                </div>
                <div class="{{ $note }} top-[52px] right-1 rotate-5">
                    <p class="text-[13px] font-semibold text-[#5b6770]">Dicari</p>
                    <p class="text-[16px] leading-tight font-extrabold text-[#00382a]">Kipas angin kos</p>
                    <p class="mt-1.5 text-[13px] text-[#3f5249]">Maks. Rp 90.000</p>
                </div>
            </div>
        </div>

        <div data-banner-slide class="{{ $slide }}" role="group" aria-roledescription="slide" aria-label="3 dari 3">
            <div class="relative z-10 lg:max-w-[450px] lg:flex-1 xl:max-w-[600px]">
                <h2 class="{{ $title }}">Ketemu di kampus, cek barang, baru bayar</h2>
                <p class="{{ $text }}">Pilih titik COD resmi UNSIKA atau UBP saat membuat transaksi.</p>
                <a href="{{ route('help.show', 'titik-cod') }}" class="{{ $primary }} mt-[18px]">Lihat titik COD</a>
            </div>
            <svg data-banner-gambar viewBox="0 0 360 240" aria-hidden="true" class="absolute right-2.5 bottom-3 w-[182px] sm:right-10 sm:bottom-6 max-[359px]:w-[150px] sm:w-[260px] lg:right-[100px] lg:bottom-[52px] lg:w-[290px] xl:right-[110px] xl:bottom-[33px] xl:w-[350px]">
                <path d="M20 70 150 24 340 66 336 214 170 236 14 190Z" fill="#dcefe6"/>
                <path d="M20 128 338 150M118 36 142 232M236 44 222 228" stroke="#fff" stroke-width="13"/>
                <g fill="#9fd9c3">
                    <rect x="40" y="82" width="60" height="30" rx="5"/>
                    <rect x="150" y="62" width="60" height="58" rx="5"/>
                    <rect x="254" y="84" width="58" height="42" rx="5"/>
                    <rect x="42" y="152" width="70" height="38" rx="5"/>
                    <rect x="250" y="172" width="64" height="30" rx="5"/>
                </g>
                <path d="M66 172Q120 128 182 146T286 108" fill="none" stroke="#00523f" stroke-width="4" stroke-dasharray="2 10" stroke-linecap="round"/>
                <circle cx="66" cy="172" r="9" fill="#00523f" stroke="#fff" stroke-width="4"/>
                <g data-banner-pin>
                    <path d="M190 158s-38-36-38-68a38 38 0 0 1 76 0c0 32-38 68-38 68Z" fill="#f5c842"/>
                    <circle cx="190" cy="90" r="14" fill="#00382a"/>
                </g>
            </svg>
        </div>
    </div>

    <button type="button" data-banner-prev aria-label="Slide sebelumnya" class="{{ $arrow }} left-[22px]">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
    </button>
    <button type="button" data-banner-next aria-label="Slide berikutnya" class="{{ $arrow }} right-[22px]">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
    </button>

    <div class="absolute bottom-1 left-[17px] z-20 flex items-center sm:left-[35px] lg:left-[87px]">
        @foreach (['Marketplace preloved', 'Wishlist', 'Titik COD'] as $label)
            <button type="button" data-banner-dot aria-label="Slide {{ $loop->iteration }}: {{ $label }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" class="group flex h-11 cursor-pointer items-center px-[5px] focus-visible:outline-3 focus-visible:-outline-offset-4 focus-visible:outline-[#f5c842]">
                <span class="block h-2.5 w-2.5 overflow-hidden rounded-full bg-white/38 transition-[width] duration-300 group-aria-[current=true]:w-11">
                    <span data-banner-isi class="block h-full origin-left rounded-full bg-[#f5c842] opacity-0 group-aria-[current=true]:opacity-100"></span>
                </span>
            </button>
        @endforeach
        <button type="button" data-banner-toggle aria-label="Hentikan geser otomatis" class="grid size-11 cursor-pointer place-items-center text-[#dcefe6] focus-visible:outline-3 focus-visible:-outline-offset-4 focus-visible:outline-[#f5c842] motion-reduce:hidden">
            <svg class="hidden size-[18px] in-data-banner-berjalan:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M9 6v12M15 6v12"/></svg>
            <svg class="size-[18px] in-data-banner-berjalan:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="m8 5 11 7-11 7Z"/></svg>
        </button>
    </div>
</section>
