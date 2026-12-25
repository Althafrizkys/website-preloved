<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Daftar Transaksi — Seklov</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-seklov.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-page-transition />
    </head>
    <body class="min-h-screen bg-[#f3f8f5] font-jakarta text-[#1f2933] antialiased">
        <header class="px-4 pt-4 sm:px-6 sm:pt-6">
            <x-navbar detail />
        </header>

        @php
            $countFor = fn (string ...$keys) => collect($keys)->sum(fn ($key) => (int) ($statusCounts[$key] ?? 0));
            $summary = [
                ['label' => 'Menunggu', 'count' => $countFor('menunggu')],
                ['label' => 'Dijadwalkan', 'count' => $countFor('dijadwalkan')],
                ['label' => 'Selesai', 'count' => $countFor('selesai', 'completed')],
            ];
            $tabClass = fn (bool $active) => $active
                ? 'bg-[#f3f8f5] text-[#00382a] shadow-[0_4px_12px_rgba(0,20,15,0.25)]'
                : 'text-white hover:bg-white/10';
            $steps = ['Dipesan', 'Dikonfirmasi', 'COD selesai'];
        @endphp

        <section class="mx-auto mt-5 max-w-[1184px] px-4 sm:mt-6 sm:px-6">
            <nav class="mb-3 flex items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-[#1f2933]">Daftar Transaksi</span>
            </nav>

            <div class="relative overflow-hidden rounded-[26px] px-5 py-6 text-white sm:rounded-[32px] sm:px-8 sm:py-7"
                style="background: radial-gradient(circle at 12% 12%, rgba(159, 225, 203, 0.35), transparent 40%), linear-gradient(135deg, #002f23 0%, #00523f 55%, #0b8f6c 100%);">
                <div class="pointer-events-none absolute inset-0 [background-image:radial-gradient(rgba(255,255,255,0.10)_1px,transparent_1px)] [background-size:18px_18px]" aria-hidden="true"></div>
                <div class="relative">
                    <h1 class="text-[26px] leading-tight font-extrabold tracking-[-0.02em] sm:text-[30px]">Daftar Transaksi COD</h1>
                    <p class="mt-1.5 text-[14px] text-white/85 sm:text-[15px]">Pantau pesananmu dari dipesan sampai COD selesai.</p>

                    <div class="mt-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between" data-swap-region="tab">
                        <div class="grid grid-cols-3 gap-2 sm:flex sm:gap-2.5">
                            @foreach ($summary as $box)
                                <div class="rounded-[18px] bg-white/14 px-4 py-2.5">
                                    <p class="text-[20px] leading-tight font-extrabold">{{ $box['count'] }}</p>
                                    <p class="text-[12px] text-white/80">{{ $box['label'] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex w-full rounded-full bg-white/14 p-1.5 sm:w-fit" role="tablist" aria-label="Jenis transaksi">
                            <a href="{{ route('transactions.index', ['tab' => 'pembelian']) }}" role="tab" data-swap-link aria-selected="{{ $currentTab === 'pembelian' ? 'true' : 'false' }}" @if ($currentTab === 'pembelian') style="view-transition-name: tab-transaksi" @endif
                                class="flex h-10 flex-1 items-center justify-center rounded-full px-5 text-[14px] font-bold transition sm:flex-none {{ $tabClass($currentTab === 'pembelian') }}">Pembelian Saya</a>
                            <a href="{{ route('transactions.index', ['tab' => 'penjualan']) }}" role="tab" data-swap-link aria-selected="{{ $currentTab === 'penjualan' ? 'true' : 'false' }}" @if ($currentTab === 'penjualan') style="view-transition-name: tab-transaksi" @endif
                                class="flex h-10 flex-1 items-center justify-center rounded-full px-5 text-[14px] font-bold transition sm:flex-none {{ $tabClass($currentTab === 'penjualan') }}">Penjualan Saya</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <main class="mx-auto max-w-[1184px] px-4 pt-5 pb-16 sm:px-6" data-swap-region="isi" data-swap-content>
            @if ($currentTab === 'penjualan')
                @if ($errors->any())
                    <p class="mb-4 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]" role="alert">{{ $errors->first() }}</p>
                @endif

                <form method="GET" action="{{ route('transactions.index') }}" class="mb-5 flex flex-col gap-3 rounded-[24px] border border-[#e1ece6] bg-white p-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between sm:rounded-[28px] sm:p-5">
                    <input type="hidden" name="tab" value="penjualan">
                    <div class="flex flex-wrap items-end gap-3">
                        <label for="filter-start" class="block text-[13px] font-bold">
                            Dari Tanggal
                            <input id="filter-start" type="date" name="start" value="{{ $startDate ?? '' }}"
                                class="mt-1.5 block h-11 w-full rounded-full border-2 border-transparent bg-[#e4eee9] px-4 text-[14px] font-medium outline-none focus:border-[#00523f] focus:bg-white sm:w-auto">
                        </label>
                        <label for="filter-end" class="block text-[13px] font-bold">
                            Sampai Tanggal
                            <input id="filter-end" type="date" name="end" value="{{ $endDate ?? '' }}"
                                class="mt-1.5 block h-11 w-full rounded-full border-2 border-transparent bg-[#e4eee9] px-4 text-[14px] font-medium outline-none focus:border-[#00523f] focus:bg-white sm:w-auto">
                        </label>
                        <button type="submit" class="h-11 cursor-pointer rounded-full border-[1.5px] border-[#00523f] bg-white px-5 text-[14px] font-bold text-[#00523f] transition hover:bg-[#f3f8f5]">Tampilkan</button>
                        @if (! empty($startDate) || ! empty($endDate))
                            <a href="{{ route('transactions.index', ['tab' => 'penjualan']) }}" class="inline-flex h-11 items-center px-2 text-[14px] font-semibold text-[#5b6770] hover:text-[#00523f]">Reset</a>
                        @endif
                    </div>
                    <a href="{{ route('transactions.export', array_filter(['start' => $startDate ?? null, 'end' => $endDate ?? null])) }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-5 text-[14px] font-bold text-white transition hover:brightness-110">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/></svg>
                        Export Excel
                    </a>
                </form>
            @endif

            @if ($transactions->isEmpty())
                <section class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-14 text-center">
                    <h2 class="text-[19px] font-extrabold text-[#00382a]">Belum ada transaksi</h2>
                    <p class="mt-2 text-[14px] text-[#5b6770]">
                        {{ $currentTab === 'penjualan' ? 'Belum ada pembeli yang memesan barangmu.' : 'Kamu belum pernah membuat pesanan COD di kampus.' }}
                    </p>
                    <a href="{{ route('home') }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-6 text-[15px] font-bold text-white transition hover:brightness-110">Jelajahi Barang Preloved</a>
                </section>
            @else
                <div class="flex flex-col gap-3.5">
                    @foreach ($transactions as $transaction)
                        @php
                            $firstItem = $transaction->items->first();
                            $cover = $firstItem?->product?->media->firstWhere('media_type', 'foto');
                            $contact = $currentTab === 'penjualan' ? $transaction->buyer : $transaction->seller;
                            $reached = match ($transaction->transaction_status) {
                                'menunggu' => 1,
                                'dijadwalkan' => 2,
                                'selesai', 'completed' => 3,
                                default => 0,
                            };
                            $extraItems = $transaction->items->count() - 1;
                        @endphp
                        <article class="kartu-muncul flex flex-col gap-4 rounded-[24px] border border-[#e1ece6] bg-white p-4 sm:flex-row sm:items-center sm:gap-5 sm:rounded-[28px] sm:p-5">
                            <div class="flex min-w-0 flex-1 gap-4">
                                <div class="size-[76px] shrink-0 overflow-hidden rounded-[20px] bg-[#e4eee9] sm:size-[92px] sm:rounded-[22px]">
                                    @if ($cover)
                                        <img src="{{ $cover->small_url }}" alt="" class="size-full object-cover">
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770]">
                                        <span class="rounded-full px-2.5 py-1 text-[12px] font-bold {{ $transaction->status_badge_class }}">{{ $transaction->status_label }}</span>
                                        <span>Pesanan #{{ $transaction->transaction_id }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span>{{ $transaction->created_at?->format('d M Y') }}</span>
                                    </div>
                                    <h2 class="mt-2 text-[16px] leading-snug font-extrabold break-words sm:text-[17px]">
                                        {{ $firstItem?->item_name_snapshot ?? $firstItem?->product?->product_name ?? 'Barang' }}
                                        @if ($extraItems > 0)
                                            <span class="text-[13px] font-semibold text-[#5b6770]">+{{ $extraItems }} barang lain</span>
                                        @endif
                                    </h2>
                                    <p class="mt-1 text-[13px] text-[#5b6770]">
                                        {{ $contact?->name ? ($currentTab === 'penjualan' ? 'Pembeli' : 'Penjual').': '.$contact->name.' · ' : '' }}COD {{ $transaction->meetingPoint?->campus }}, {{ $transaction->meetingPoint?->point_name }}
                                    </p>

                                    @if ($transaction->cancel_reason)
                                        <p class="mt-2 text-[13px] break-words text-[#9b3434]"><span class="font-bold">{{ $transaction->cancelled_by_label }}:</span> {{ $transaction->cancel_reason }}</p>
                                    @endif

                                    @if ($reached > 0)
                                        <ol class="mt-3.5 flex items-center gap-2" aria-label="Progres pesanan">
                                            @foreach ($steps as $i => $step)
                                                <li class="relative flex items-center gap-1.5 text-[12px] font-bold {{ $i < $reached ? 'text-[#00382a]' : 'text-[#6b7a82]' }}">
                                                    <span class="size-3 shrink-0 rounded-full {{ $i < $reached ? 'bg-[#00523f]' : 'bg-[#cfe0d7]' }}"></span>
                                                    {{-- Di HP hanya langkah terakhir yang tercapai yang bertulisan, supaya barisnya muat. --}}
                                                    <span class="whitespace-nowrap {{ $i + 1 === $reached ? '' : 'max-sm:sr-only' }}">{{ $step }}</span>
                                                </li>
                                                @if (! $loop->last)
                                                    <li class="h-[3px] min-w-4 flex-1 rounded-full {{ $i + 1 < $reached ? 'bg-[#00523f]' : 'bg-[#e1ece6]' }}" aria-hidden="true"></li>
                                                @endif
                                            @endforeach
                                        </ol>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3 border-t border-[#eef4f1] pt-3 sm:flex-col sm:items-end sm:border-0 sm:pt-0">
                                <div class="sm:text-right">
                                    <p class="text-[12px] text-[#5b6770]">Total Bayar (COD)</p>
                                    <p class="text-[20px] leading-tight font-extrabold text-[#00523f] sm:text-[22px]">Rp{{ number_format((float) $transaction->total_price, 0, ',', '.') }}</p>
                                </div>
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($contact)
                                        <a href="{{ route('transactions.chat', $transaction) }}" class="inline-flex h-11 items-center rounded-full bg-[#e4eee9] px-4 text-[14px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">
                                            Hubungi {{ $currentTab === 'penjualan' ? 'Pembeli' : 'Penjual' }}
                                        </a>
                                    @endif
                                    <a href="{{ route('transactions.show', $transaction) }}" class="inline-flex h-11 items-center rounded-full bg-[#00523f] px-5 text-[14px] font-bold text-white transition hover:bg-[#006c52]">Lihat Detail</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $transactions->links() }}
                </div>
            @endif
        </main>
    </body>
</html>
