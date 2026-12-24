<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Pusat Notifikasi — Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
    </head>
    <body class="flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar />
        </header>

        @php
            $pillOn = 'inline-flex h-10 cursor-pointer items-center rounded-full bg-[#00523f] px-4 text-[14px] font-bold text-white transition';
            $pillOff = 'inline-flex h-10 cursor-pointer items-center rounded-full bg-[#e4eee9] px-4 text-[14px] font-bold text-[#1f2933] transition hover:bg-[#d6e6de]';
            $segment = 'flex h-9 cursor-pointer items-center rounded-full px-4 text-[13px] font-bold text-[#3f5249] transition hover:text-[#00382a]';
            $segmentOn = 'flex h-9 items-center rounded-full bg-white px-4 text-[13px] font-bold text-[#00382a] shadow-[0_2px_6px_rgba(0,47,35,0.12)] transition';
            $filterUrl = fn (array $change) => route('notifications.index', array_filter([...$filters, ...$change], fn ($value) => $value !== 'semua'));
        @endphp

        <main class="mx-auto w-full flex-1 max-w-[900px] px-4 pt-6 pb-16 sm:px-6">
            <nav class="flex items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-[#1f2933]">Pusat Notifikasi</span>
            </nav>

            <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-[26px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[30px]">Pusat Notifikasi</h1>
                    <p class="mt-1 text-[14px] text-[#5b6770] sm:text-[15px]">{{ $unreadCount > 0 ? $unreadCount.' belum dibaca. Langsung tindak lanjuti dari sini.' : 'Semua notifikasi sudah dibaca.' }}</p>
                </div>
                <button type="button" data-mark-all-read class="inline-flex h-10 cursor-pointer items-center rounded-full bg-[#e4eee9] px-4 text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Tandai semua dibaca</button>
            </div>

            <div class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between" data-swap-region="filter">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter notifikasi">
                    @foreach (['semua' => 'Semua', 'belum_dibaca' => 'Belum dibaca'] as $value => $label)
                        <a data-swap-link href="{{ $filterUrl(['status' => $value]) }}" @if ($filters['status'] === $value) aria-current="true" @endif class="{{ $filters['status'] === $value ? $pillOn : $pillOff }}">{{ $label }}</a>
                    @endforeach
                    <span class="mx-1 hidden w-px self-stretch bg-[#cfe0d7] sm:block" aria-hidden="true"></span>
                    @foreach (['semua' => 'Semua jenis', 'negosiasi' => 'Tawaran', 'transaksi' => 'Transaksi', 'favorit' => 'Favorit'] as $value => $label)
                        <a data-swap-link href="{{ $filterUrl(['jenis' => $value]) }}" @if ($filters['jenis'] === $value) aria-current="true" @endif class="{{ $filters['jenis'] === $value ? $pillOn : $pillOff }}">{{ $label }}</a>
                    @endforeach
                </div>

                <div class="flex w-fit shrink-0 gap-1 rounded-full bg-[#e4eee9] p-1 whitespace-nowrap" role="group" aria-label="Tampilkan notifikasi sebagai">
                    @foreach (['penjual' => 'Sebagai Penjual', 'pembeli' => 'Sebagai Pembeli'] as $value => $label)
                        <a data-swap-link href="{{ $filterUrl(['peran' => $value]) }}" @if ($filters['peran'] === $value) aria-current="true" style="view-transition-name: tab-peran" @endif class="{{ $filters['peran'] === $value ? $segmentOn : $segment }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            <div data-swap-region="isi" data-swap-content>
            <div data-notification-list class="mt-4 flex flex-col gap-3">
                @forelse ($notifications as $notification)
                    @include('notifications._card', ['notification' => $notification])
                @empty
                    <div class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white py-14 text-center text-[14px] text-[#5b6770]">
                        Belum ada notifikasi untuk pilihan ini.
                    </div>
                @endforelse
            </div>

            @if ($notifications->hasPages())
                <div class="mt-6">{{ $notifications->links() }}</div>
            @endif
            </div>
        </main>

        <x-site-footer />
    </body>
</html>
