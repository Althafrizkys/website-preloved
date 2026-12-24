@props(['detail' => false, 'search' => null, 'filters' => []])

@php
    $iconButton = 'relative flex size-11 shrink-0 items-center justify-center rounded-full bg-white/12 text-white transition hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#b7f0dc]';
    $countBadge = 'absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#b7f0dc] px-1 text-[11px] font-extrabold text-[#00382a]';
    $drawerItem = 'flex min-h-12 items-center gap-3 rounded-[16px] px-3 text-[15px] font-semibold text-[#1f2933] transition hover:bg-[#e4eee9]';
    $drawerIcon = 'flex size-9 shrink-0 items-center justify-center rounded-full bg-[#e4eee9] text-[#00523f]';
    $menuItem = 'flex min-h-11 w-full items-center gap-2.5 rounded-[14px] px-3 text-left text-[14px] font-semibold text-[#1f2933] transition hover:bg-[#e4eee9]';
    // Tautan "Lainnya" untuk menu akun (desktop) dan drawer (HP). Halaman bantuan ditambahkan di sini nanti.
    $moreLinks = [
        ['Pusat bantuan', route('help.index'), '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/>'],
        ['Syarat & ketentuan', route('help.show', 'syarat-ketentuan'), '<path d="M6 3.5h9l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z"/><path d="M9 12h6M9 16h6"/>'],
        ['Kebijakan privasi', route('help.show', 'kebijakan-privasi'), '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>'],
        ['Tentang kami', route('about'), '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'],
        ['FAQ', route('faq'), '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/>'],
        ['Hubungi kami', 'mailto:seklov.app@gmail.com', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>'],
    ];
@endphp

{{-- Navbar desktop --}}
<nav class="mx-auto hidden w-full items-center gap-3.5 rounded-[28px] bg-[#00523f] py-2.5 pl-3.5 pr-3 font-jakarta text-white shadow-[0_12px_28px_rgba(0,47,35,0.18)] lg:flex {{ $detail ? 'max-w-[1184px]' : 'max-w-[1272px]' }}">
    <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 rounded-[14px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#b7f0dc]" aria-label="Seklov, beranda">
        <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-[38px] rounded-[12px] ring-1 ring-white/30">
        <span class="text-[19px] font-extrabold tracking-[-0.02em]">Seklov</span>
    </a>

    @if ($search !== null)
        <form method="GET" action="{{ route('home') }}" role="search" class="min-w-0 flex-1">
            @foreach ($filters as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <label class="flex h-[46px] items-center gap-2.5 rounded-full border-2 border-transparent bg-[#f3f8f5] px-[18px] text-[#1f2933] transition focus-within:border-[#b7f0dc]">
                <svg class="size-5 shrink-0 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/>
                    <path d="m16.5 16.5 4 4" stroke="currentColor" stroke-linecap="round" stroke-width="2"/>
                </svg>
                <span class="sr-only">Cari nama barang</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari kalkulator, buku, kipas angin..." class="min-w-0 flex-1 border-0 bg-transparent text-[15px] outline-none placeholder:text-[#6b7a82] focus:ring-0">
            </label>
        </form>
    @endif

    <div class="ml-auto flex shrink-0 items-center gap-2">
        @auth
            <a href="{{ route('cart.index') }}" title="Keranjang" aria-label="Keranjang" class="{{ $iconButton }}">
                <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                    <circle cx="10" cy="20" r="1.2" fill="currentColor"/>
                    <circle cx="18" cy="20" r="1.2" fill="currentColor"/>
                </svg>
                @if (($cartCount ?? 0) > 0)
                    <span data-cart-badge class="{{ $countBadge }}">{{ $cartCount > 9 ? '9+' : $cartCount }}</span>
                @endif
            </a>
            <a href="{{ route('transactions.index') }}" title="Daftar Transaksi" aria-label="Daftar Transaksi" class="{{ $iconButton }}">
                <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M6 3.5h9l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M14.5 3.8V8h4.2M9 12h6M9 16h6" stroke="currentColor" stroke-linecap="round" stroke-width="1.8"/>
                </svg>
            </a>
            <a href="{{ route('wishlist.index') }}" title="Wishlist / Permintaan Barang" aria-label="Wishlist / Permintaan Barang" class="{{ $iconButton }}">
                <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 20.5s-8-4.6-8-11A4.5 4.5 0 0 1 12 6.8 4.5 4.5 0 0 1 20 9.5c0 6.4-8 11-8 11Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                </svg>
            </a>
            <a href="{{ route('chat.index') }}" data-unread-url="{{ route('chat.unread') }}" title="Pesan" aria-label="Pesan" class="{{ $iconButton }}">
                <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                </svg>
                <span data-chat-badge class="{{ $unreadChatCount > 0 ? '' : 'hidden ' }}{{ $countBadge }}" data-count="{{ $unreadChatCount }}">{{ $unreadChatCount > 9 ? '9+' : $unreadChatCount }}</span>
            </a>
            <button type="button" data-notification-trigger title="Pusat Notifikasi" aria-label="Pusat Notifikasi" class="{{ $iconButton }} cursor-pointer">
                <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                </svg>
                <span data-notification-badge data-count="{{ $unreadNotificationCount ?? 0 }}" class="{{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'hidden ' }}{{ $countBadge }}">
                    {{ ($unreadNotificationCount ?? 0) > 9 ? '9+' : ($unreadNotificationCount ?? 0) }}
                </span>
            </button>

            {{-- Menu akun: nama, profil, dashboard admin, logout --}}
            <details data-account-menu class="relative ml-1">
                <summary class="flex h-[46px] cursor-pointer list-none items-center gap-2 rounded-full border-[1.5px] border-white/30 py-0 pl-1 pr-3 text-[14px] font-bold transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#b7f0dc] [&::-webkit-details-marker]:hidden">
                    <span class="rounded-full ring-2 ring-[#b7f0dc]">
                        <x-avatar :user="auth()->user()" size="size-9" text="text-sm" />
                    </span>
                    <span class="max-w-[120px] truncate">{{ auth()->user()->name }}</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"/></svg>
                    <span class="sr-only">Buka menu akun</span>
                </summary>
                <div class="absolute right-0 top-full z-50 mt-2.5 w-[260px] rounded-[22px] bg-[#f3f8f5] p-2 text-[#1f2933] shadow-[0_18px_40px_rgba(0,30,22,0.28)]">
                    <div class="mb-1.5 flex items-center gap-2.5 border-b border-[#e1ece6] px-2.5 pb-3 pt-2.5">
                        <x-avatar :user="auth()->user()" size="size-10" text="text-base" />
                        <div class="min-w-0">
                            <p class="truncate text-[15px] font-bold">{{ auth()->user()->name }}</p>
                            <p class="truncate text-[12px] text-[#5b6770]">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                    <a href="{{ route('profile.me') }}" class="{{ $menuItem }}">Profil saya</a>
                    <a href="{{ route('profile.me', ['tab' => 'favorit']) }}" class="{{ $menuItem }}">Favorit saya</a>
                    <a href="{{ route('profile.edit') }}" class="{{ $menuItem }}">Edit profil</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="{{ $menuItem }}">Dashboard Admin</a>
                    @endif
                    <div class="mt-1.5 border-t border-[#e1ece6] pt-1.5">
                        <p class="px-3 pt-1 pb-1 text-[12px] font-bold text-[#5b6770]">Lainnya</p>
                        @foreach ($moreLinks as [$label, $url])
                            <a href="{{ $url }}" class="{{ $menuItem }}">{{ $label }}</a>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1.5 border-t border-[#e1ece6] pt-1.5">
                        @csrf
                        <button type="submit" class="{{ $menuItem }} cursor-pointer text-[#a12b2b] hover:bg-red-50">Logout</button>
                    </form>
                </div>
            </details>
        @endauth

        @guest
            <a href="{{ route('login') }}" class="inline-flex h-[46px] items-center rounded-full px-5 text-[15px] font-bold text-white transition hover:bg-white/10">Login</a>
            <a href="{{ route('register') }}" class="inline-flex h-[46px] items-center rounded-full bg-[#f3f8f5] px-[22px] text-[15px] font-bold text-[#00382a] transition hover:bg-white">Register</a>
        @endguest
    </div>
</nav>

{{-- Navbar mobile --}}
<div class="mx-auto w-full max-w-[1320px] font-jakarta lg:hidden">
    <div class="flex items-center justify-between gap-2 rounded-[22px] bg-[#00523f] py-2 pl-3 pr-2 text-white shadow-[0_10px_24px_rgba(0,47,35,0.16)]">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="Seklov, beranda">
            <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-[34px] rounded-[10px] ring-1 ring-white/30">
            <span class="text-[17px] font-extrabold">Seklov</span>
        </a>
        <div class="flex items-center gap-1.5">
            @auth
                <a href="{{ route('cart.index') }}" title="Keranjang" aria-label="Keranjang" class="{{ $iconButton }}">
                    <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                        <circle cx="10" cy="20" r="1.2" fill="currentColor"/>
                        <circle cx="18" cy="20" r="1.2" fill="currentColor"/>
                    </svg>
                    @if (($cartCount ?? 0) > 0)
                        <span data-cart-badge class="{{ $countBadge }}">{{ $cartCount > 9 ? '9+' : $cartCount }}</span>
                    @endif
                </a>
                <a href="{{ route('chat.index') }}" data-unread-url="{{ route('chat.unread') }}" title="Pesan" aria-label="Pesan" class="{{ $iconButton }}">
                    <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                    </svg>
                    <span data-chat-badge class="{{ $unreadChatCount > 0 ? '' : 'hidden ' }}{{ $countBadge }}" data-count="{{ $unreadChatCount }}">{{ $unreadChatCount > 9 ? '9+' : $unreadChatCount }}</span>
                </a>
            @endauth
            <button
                type="button"
                data-mobile-navigation-toggle
                aria-label="Buka menu navigasi"
                aria-controls="mobile-navigation"
                aria-expanded="false"
                class="{{ $iconButton }} cursor-pointer"
            >
                <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-linecap="round" stroke-width="2"/>
                </svg>
                @auth
                    {{-- Di HP lonceng ada di dalam menu, jadi angkanya juga tampil di tombol menu. --}}
                    <span data-notification-badge class="{{ $unreadNotificationCount > 0 ? '' : 'hidden ' }}{{ $countBadge }}">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                @endauth
            </button>
        </div>
    </div>

    @if ($search !== null)
        <form method="GET" action="{{ route('home') }}" role="search" class="mt-2.5">
            @foreach ($filters as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <label class="flex h-[46px] items-center gap-2.5 rounded-full border-2 border-transparent bg-[#e4eee9] px-4 text-[#1f2933] transition focus-within:border-[#00523f] focus-within:bg-[#f3f8f5]">
                <svg class="size-5 shrink-0 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/>
                    <path d="m16.5 16.5 4 4" stroke="currentColor" stroke-linecap="round" stroke-width="2"/>
                </svg>
                <span class="sr-only">Cari nama barang</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama barang..." class="min-w-0 flex-1 border-0 bg-transparent text-[16px] outline-none placeholder:text-[#6b7a82] focus:ring-0">
            </label>
        </form>
    @endif
</div>

{{-- Drawer menu mobile (dibuka-tutup oleh resources/js/mobile-navigation.js) --}}
<div data-mobile-navigation class="pointer-events-none fixed inset-0 z-[60] font-jakarta lg:hidden" aria-hidden="true">
    <button type="button" data-mobile-navigation-overlay tabindex="-1" aria-label="Tutup menu navigasi" class="absolute inset-0 h-full w-full bg-[#001e16]/55 opacity-0 transition-opacity duration-300 ease-out"></button>
    <aside id="mobile-navigation" data-mobile-navigation-drawer role="dialog" aria-modal="true" aria-label="Menu navigasi Seklov" class="absolute inset-y-0 left-0 in-aria-hidden:-left-1 flex w-[round(down,min(21rem,85vw),1px)] -translate-x-full flex-col overflow-y-auto rounded-r-[28px] bg-[#f3f8f5] text-[#1f2933] shadow-[0_16px_40px_rgba(0,30,22,0.35)] in-aria-hidden:shadow-none transition-[translate,box-shadow] duration-300 ease-out">
        <div class="flex items-center justify-between bg-[#00523f] py-3.5 pl-[18px] pr-3.5 text-white">
            <a href="{{ route('home') }}" data-mobile-navigation-close class="flex items-center gap-2" aria-label="Seklov, beranda">
                <img src="{{ asset('images/logo-seklov.png') }}" alt="" class="size-[34px] rounded-[10px] ring-1 ring-white/30">
                <span class="text-[17px] font-extrabold">Seklov</span>
            </a>
            <button type="button" data-mobile-navigation-close aria-label="Tutup menu navigasi" class="{{ $iconButton }} cursor-pointer">
                <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-linecap="round" stroke-width="2"/>
                </svg>
            </button>
        </div>

        <div class="flex flex-1 flex-col gap-3.5 overflow-y-auto px-4 py-[18px]">
            @auth
                <a href="{{ route('profile.me') }}" data-mobile-navigation-close class="flex items-center gap-3 rounded-[20px] border border-[#e1ece6] bg-white p-2.5 transition hover:border-[#00523f]/40">
                    <x-avatar :user="auth()->user()" size="size-11" text="text-base" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[15px] font-bold">{{ auth()->user()->name }}</span>
                        <span class="block text-[13px] text-[#5b6770]">Lihat profil saya</span>
                    </span>
                </a>
            @endauth

            <x-sell-button label="+ Jual barang" data-mobile-navigation-close class="flex h-12 w-full shrink-0 items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[15px] font-bold text-white shadow-[0_6px_16px_rgba(0,82,63,0.30)] transition hover:brightness-110" />


            @auth
                <nav aria-label="Menu" class="flex flex-col gap-0.5">
                    <a href="{{ route('cart.index') }}" data-mobile-navigation-close class="{{ $drawerItem }}">
                        <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 1.9-1.4L21 8H6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/><circle cx="10" cy="20" r="1.2" fill="currentColor"/><circle cx="18" cy="20" r="1.2" fill="currentColor"/></svg></span>
                        <span class="flex-1">Keranjang</span>
                        @if (($cartCount ?? 0) > 0)
                            <span class="flex h-[22px] min-w-[22px] items-center justify-center rounded-full bg-[#00523f] px-1.5 text-[11px] font-extrabold text-white">{{ $cartCount > 9 ? '9+' : $cartCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('transactions.index') }}" data-mobile-navigation-close class="{{ $drawerItem }}">
                        <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3.5h9l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.9"/><path d="M9 12h6M9 16h6" stroke="currentColor" stroke-linecap="round" stroke-width="1.9"/></svg></span>
                        <span class="flex-1">Daftar Transaksi</span>
                    </a>
                    <a href="{{ route('wishlist.index') }}" data-mobile-navigation-close class="{{ $drawerItem }}">
                        <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20.5s-8-4.6-8-11A4.5 4.5 0 0 1 12 6.8 4.5 4.5 0 0 1 20 9.5c0 6.4-8 11-8 11Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/></svg></span>
                        <span class="flex-1">Wishlist / Permintaan Barang</span>
                    </a>
                    <a href="{{ route('chat.index') }}" data-mobile-navigation-close class="{{ $drawerItem }}">
                        <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/></svg></span>
                        <span class="flex-1">Pesan</span>
                        <span data-chat-badge class="{{ $unreadChatCount > 0 ? '' : 'hidden ' }}flex h-[22px] min-w-[22px] items-center justify-center rounded-full bg-[#00523f] px-1.5 text-[11px] font-extrabold text-white" data-count="{{ $unreadChatCount }}">{{ $unreadChatCount > 9 ? '9+' : $unreadChatCount }}</span>
                    </a>
                    <button type="button" data-notification-trigger data-mobile-navigation-close aria-label="Buka notifikasi" class="{{ $drawerItem }} w-full cursor-pointer text-left">
                        <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/></svg></span>
                        <span class="flex-1">Notifikasi</span>
                        <span data-notification-badge data-count="{{ $unreadNotificationCount ?? 0 }}" class="{{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'hidden ' }}flex h-[22px] min-w-[22px] items-center justify-center rounded-full bg-[#00523f] px-1.5 text-[11px] font-extrabold text-white">
                            {{ ($unreadNotificationCount ?? 0) > 9 ? '9+' : ($unreadNotificationCount ?? 0) }}
                        </span>
                    </button>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" data-mobile-navigation-close class="{{ $drawerItem }}">
                            <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" stroke="currentColor" stroke-linejoin="round" stroke-width="1.9"/></svg></span>
                            <span class="flex-1">Dashboard Admin</span>
                        </a>
                    @endif
                </nav>

                <nav aria-label="Lainnya" class="flex flex-col gap-0.5 border-t border-[#e1ece6] pt-3">
                    <p class="px-3 pb-1 text-[12px] font-bold text-[#5b6770]">Lainnya</p>
                    @foreach ($moreLinks as [$label, $url, $icon])
                        <a href="{{ $url }}" data-mobile-navigation-close class="{{ $drawerItem }}">
                            <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></span>
                            <span class="flex-1">{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>

                <form method="POST" action="{{ route('logout') }}" class="mt-auto border-t border-[#e1ece6] pt-3">
                    @csrf
                    <button type="submit" class="flex min-h-12 w-full cursor-pointer items-center rounded-[16px] px-3 text-left text-[15px] font-bold text-[#a12b2b] transition hover:bg-red-50">Logout</button>
                </form>
            @else

                <nav aria-label="Lainnya" class="flex flex-col gap-0.5 ">
                    <p class="px-3 pb-1 text-[12px] font-bold text-[#5b6770]">Lainnya</p>
                    @foreach ($moreLinks as [$label, $url, $icon])
                        <a href="{{ $url }}" data-mobile-navigation-close class="{{ $drawerItem }}">
                            <span class="{{ $drawerIcon }}"><svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></span>
                            <span class="flex-1">{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="mt-auto flex flex-col gap-2 border-t border-[#e1ece6] pt-3.5">
                    <a href="{{ route('login') }}" data-mobile-navigation-close class="flex h-12 items-center justify-center rounded-full bg-[#00523f] text-[15px] font-bold text-white">Login</a>
                    <a href="{{ route('register') }}" data-mobile-navigation-close class="flex h-12 items-center justify-center rounded-full border-[1.5px] border-[#00523f] text-[15px] font-bold text-[#00523f]">Register</a>
                </div>
            @endauth
        </div>
    </aside>
</div>

@auth
    @include('notifications._modal')

    @once
        <script nonce="{{ Vite::cspNonce() }}">
            // Tutup menu akun saat klik di luar atau menekan Escape.
            document.addEventListener('click', function (event) {
                document.querySelectorAll('[data-account-menu][open]').forEach(function (menu) {
                    if (!menu.contains(event.target)) menu.removeAttribute('open');
                });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                document.querySelectorAll('[data-account-menu][open]').forEach(function (menu) {
                    menu.removeAttribute('open');
                    menu.querySelector('summary').focus();
                });
            });
        </script>
    @endonce
@endauth
