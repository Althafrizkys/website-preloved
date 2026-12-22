<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Pesan — Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
    </head>
    <body class="min-h-screen bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar />
        </header>

        <main class="mx-auto max-w-[1272px] px-4 pt-5 pb-10 sm:px-6">
            @php
                [$backUrl, $backLabel] = match (true) {
                    $active === null => [route('home'), 'Kembali ke beranda'],
                    $active->wishlist_request_id !== null => [route('wishlist.index'), 'Kembali ke permintaan barang'],
                    $active->product !== null => [route('products.show', $active->product), 'Kembali ke produk'],
                    default => [route('store.show', (int) $active->buyer_id === (int) auth()->id() ? $active->seller_id : $active->buyer_id), 'Kembali ke profil'],
                };
            @endphp
            <a href="{{ $backUrl }}" class="mb-3 inline-flex h-10 items-center gap-2 rounded-full bg-[#e4eee9] px-4 text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">
                <span aria-hidden="true">←</span> {{ $backLabel }}
            </a>

            <div class="flex h-[calc(100vh-200px)] min-h-[440px] gap-4 sm:min-h-[580px]">
                <aside class="{{ $active ? 'hidden lg:flex' : 'flex' }} w-full shrink-0 flex-col rounded-[24px] border border-[#e1ece6] bg-white p-4 sm:rounded-[28px] lg:w-[360px]">
                    <div class="flex items-center justify-between">
                        <h1 class="text-[24px] font-extrabold tracking-[-0.02em] text-[#00382a]">Pesan</h1>
                        <span class="text-[13px] text-[#5b6770]">{{ $conversations->count() }} chat</span>
                    </div>

                    @php
                        $tabs = ['semua' => 'Semua', 'penjual' => 'Sebagai Penjual', 'pembeli' => 'Sebagai Pembeli', 'belum' => 'Belum Dibaca'];
                    @endphp
                    <nav class="mt-3 flex flex-wrap gap-1.5" aria-label="Filter percakapan">
                        @foreach ($tabs as $key => $label)
                            <a href="{{ route('chat.index', array_filter(['filter' => $key !== 'semua' ? $key : null, 'q' => $search !== '' ? $search : null])) }}"
                               class="inline-flex h-9 items-center rounded-full px-3.5 text-[13px] font-bold transition {{ $filter === $key ? 'bg-[#00523f] text-white' : 'bg-[#e4eee9] text-[#1f2933] hover:bg-[#d6e6de]' }}">{{ $label }}</a>
                        @endforeach
                    </nav>

                    <form method="GET" action="{{ route('chat.index') }}" class="mt-3">
                        @if ($filter !== 'semua')
                            <input type="hidden" name="filter" value="{{ $filter }}">
                        @endif
                        <label class="flex h-11 items-center gap-2 rounded-full border-2 border-transparent bg-[#e4eee9] px-4 transition focus-within:border-[#00523f] focus-within:bg-white">
                            <svg class="size-[18px] shrink-0 text-[#00523f]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m16.5 16.5 4 4" stroke="currentColor" stroke-linecap="round" stroke-width="2"/></svg>
                            <span class="sr-only">Cari percakapan</span>
                            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau pesan..." class="min-w-0 flex-1 border-0 bg-transparent text-[14px] outline-none placeholder:text-[#6b7a82] focus:ring-0">
                        </label>
                    </form>

                    <div class="mt-3 min-h-0 flex-1 space-y-0.5 overflow-y-auto">
                        @forelse ($conversations as $conversation)
                            @include('chat._item', ['conversation' => $conversation])
                        @empty
                            <p class="rounded-[18px] bg-[#f3f8f5] px-4 py-6 text-center text-[13px] text-[#5b6770]">
                                {{ $search !== '' || $filter !== 'semua' ? 'Tidak ada percakapan yang cocok.' : 'Belum ada percakapan.' }}
                            </p>
                        @endforelse
                    </div>

                    <div class="mt-3 rounded-[18px] bg-[#fff3e6] px-4 py-3">
                        <p class="text-[12px] font-bold text-[#6b3a0b]">Tetap aman di Seklov</p>
                        <p class="mt-0.5 text-[12px] leading-relaxed text-[#6b3a0b]">Jangan bagikan kode OTP atau informasi pribadi melalui chat.</p>
                    </div>
                </aside>

                @if ($active)
                    @include('chat._thread')
                @else
                    <section class="hidden flex-1 items-center justify-center rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white text-[14px] text-[#5b6770] lg:flex">
                        Pilih percakapan untuk mulai membaca pesan.
                    </section>
                @endif
            </div>
        </main>
    </body>
</html>