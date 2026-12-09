<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Pusat Notifikasi — Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar />
        </header>

        @php
            $unreadCount = $notifications->where('is_read', false)->count();
            $pillOn = 'inline-flex h-10 cursor-pointer items-center rounded-full bg-[#00523f] px-4 text-[14px] font-bold text-white transition';
            $pillOff = 'inline-flex h-10 cursor-pointer items-center rounded-full bg-[#e4eee9] px-4 text-[14px] font-bold text-[#1f2933] transition hover:bg-[#d6e6de]';
            $segment = 'flex h-9 cursor-pointer items-center rounded-full px-4 text-[13px] font-bold text-[#3f5249] transition has-[:checked]:bg-white has-[:checked]:text-[#00382a] has-[:checked]:shadow-[0_2px_6px_rgba(0,47,35,0.12)] has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-[#00523f]';
        @endphp

        <main class="mx-auto w-full flex-1 max-w-[900px] px-4 pt-6 pb-16 sm:px-6" data-notification-page>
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

            <div class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter notifikasi">
                    <button type="button" data-notification-tab="semua" data-active-class="{{ $pillOn }}" data-inactive-class="{{ $pillOff }}" class="{{ $pillOn }}">Semua</button>
                    <button type="button" data-notification-tab="belum_dibaca" data-active-class="{{ $pillOn }}" data-inactive-class="{{ $pillOff }}" class="{{ $pillOff }}">Belum dibaca</button>
                    <span class="mx-1 hidden w-px self-stretch bg-[#cfe0d7] sm:block" aria-hidden="true"></span>
                    <button type="button" data-notification-type-filter="semua" data-active-class="{{ $pillOn }}" data-inactive-class="{{ $pillOff }}" class="{{ $pillOn }}">Semua jenis</button>
                    <button type="button" data-notification-type-filter="negosiasi" data-active-class="{{ $pillOn }}" data-inactive-class="{{ $pillOff }}" class="{{ $pillOff }}">Tawaran</button>
                    <button type="button" data-notification-type-filter="transaksi" data-active-class="{{ $pillOn }}" data-inactive-class="{{ $pillOff }}" class="{{ $pillOff }}">Transaksi</button>
                </div>

                <fieldset class="flex w-fit gap-1 rounded-full bg-[#e4eee9] p-1">
                    <legend class="sr-only">Tampilkan notifikasi sebagai</legend>
                    <label class="{{ $segment }}">
                        <input type="radio" name="page_notification_role" value="penjual" checked data-notification-role-radio class="sr-only">
                        Sebagai Penjual
                    </label>
                    <label class="{{ $segment }}">
                        <input type="radio" name="page_notification_role" value="pembeli" data-notification-role-radio class="sr-only">
                        Sebagai Pembeli
                    </label>
                </fieldset>
            </div>

            <div data-notification-list class="mt-4 flex flex-col gap-3">
                @forelse ($notifications as $notification)
                    @include('notifications._card', ['notification' => $notification])
                @empty
                    <div data-notification-empty-initial class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white py-14 text-center text-[14px] text-[#5b6770]">
                        Belum ada notifikasi saat ini.
                    </div>
                @endforelse

                <div data-notification-empty class="hidden rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white py-14 text-center text-[14px] text-[#5b6770]">
                    Tidak ada notifikasi yang sesuai.
                </div>
            </div>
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
