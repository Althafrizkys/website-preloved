@php
    $me = auth()->user();
    $iAmSeller = (int) $active->seller_id === (int) $me->user_id;
    $other = $iAmSeller ? $active->buyer : $active->seller;
    $product = $active->product;
    $isWishlistConversation = $active->wishlist_request_id !== null;
    $wishlist = $active->wishlistRequest;
    $roleLabel = match (true) {
        $active->isDirect() => null,
        $isWishlistConversation => $iAmSeller ? 'Pemilik wishlist' : 'Calon penjual',
        default => $iAmSeller ? 'Pembeli' : 'Penjual',
    };
    $photo = $product?->media->first();
    $lastId = $active->messages->max('message_id') ?? 0;
    $latestOffer = $active->negotiations->last();
    $latestWishlistProduct = $latestOffer?->product;
    $latestWishlistPhoto = $latestWishlistProduct?->media->first();
    $latestWishlistItemName = $latestOffer?->offered_item_name ?? $latestWishlistProduct?->product_name;
    $offerState = $latestOffer ? $latestOffer->negotiation_id.':'.$latestOffer->status : '';
    $latestOfferPriceLabel = match ($latestOffer?->status) {
        'menunggu' => 'Harga ditawarkan',
        'diterima' => 'Harga disepakati',
        'ditolak' => 'Penawaran ditolak',
        default => 'Harga penawaran',
    };
    $agreedOffer = $isWishlistConversation ? null : $active->agreedOffer();
    $wishlistIsOpen = $wishlist?->status === 'aktif' && $wishlist->expired_at?->isFuture();
@endphp
<section class="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden rounded-[24px] border border-[#e1ece6] bg-white sm:rounded-[28px]" aria-label="Percakapan">
    @if (session('success'))
        <p role="status" class="border-b border-[#cfe0d7] bg-[#dcefe6] px-5 py-2.5 text-[13px] font-medium text-[#00523f]">{{ session('success') }}</p>
    @endif
    <header class="flex items-center justify-between gap-3 border-b border-[#e1ece6] px-3 py-3 sm:px-5">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('chat.index') }}" class="mr-1 grid size-11 shrink-0 place-items-center rounded-full bg-[#e4eee9] text-[24px] text-[#00523f] transition hover:bg-[#d6e6de] focus-visible:outline-2 focus-visible:outline-[#0b8f6c] lg:hidden" aria-label="Kembali ke daftar pesan">‹</a>
            <x-profile-link :user="$other" plain class="shrink-0">
    @include('chat._avatar', ['user' => $other, 'size' => 'size-12'])
</x-profile-link>
            <div class="min-w-0">
               <p class="truncate text-[16px] font-extrabold text-[#1f2933]">
    <x-profile-link :user="$other">{{ $other?->name ?? 'Pengguna' }}</x-profile-link>
</p>
                <p class="mt-0.5 text-[12px]">
                    @if ($other?->campus)
                        <span class="inline-block max-w-full truncate rounded-full bg-[#dcefe6] px-2.5 py-0.5 align-bottom font-bold text-[#00523f]">{{ implode(' · ', array_filter([$other->campus, $roleLabel])) }}</span>
                    @else
                        <span class="text-[#5b6770]">{{ $roleLabel }}</span>
                    @endif
                </p>
            </div>
        </div>
        @if ($other)
            <details class="relative shrink-0" data-chat-actions>
                <summary class="flex size-11 cursor-pointer list-none items-center justify-center rounded-full bg-[#e4eee9] text-[#00523f] transition hover:bg-[#d6e6de] [&::-webkit-details-marker]:hidden" aria-label="Pilihan lain untuk {{ $other->name }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                </summary>
                <div class="absolute top-[calc(100%+8px)] right-0 z-20 w-[230px] rounded-[20px] border border-[#e1ece6] bg-white p-1.5 shadow-[0_18px_40px_rgba(0,47,35,0.18)]">
                    <x-profile-link :user="$other" plain class="flex h-11 items-center rounded-[14px] px-3 text-[14px] font-semibold text-[#1f2933] hover:bg-[#f3f8f5]">Lihat profil</x-profile-link>
                    <button type="button" data-user-report-open class="flex h-11 w-full cursor-pointer items-center rounded-[14px] px-3 text-left text-[14px] font-semibold text-[#a12b2b] hover:bg-[#fdecec]">Laporkan pengguna</button>
                    @if ($blockState === 'saya')
                        <form method="POST" action="{{ route('users.unblock', $other) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="flex h-11 w-full cursor-pointer items-center rounded-[14px] px-3 text-left text-[14px] font-semibold text-[#1f2933] hover:bg-[#f3f8f5]">Buka blokir</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('users.block', $other) }}" data-confirm="Blokir {{ $other->name }}? Kalian tidak bisa saling mengirim pesan sampai blokir dibuka.">
                            @csrf
                            <button type="submit" class="flex h-11 w-full cursor-pointer items-center rounded-[14px] px-3 text-left text-[14px] font-semibold text-[#a12b2b] hover:bg-[#fdecec]">Blokir pengguna</button>
                        </form>
                    @endif
                </div>
            </details>
        @endif
    </header>

    @unless ($active->isDirect())
    <div class="mx-3 mt-3 flex min-w-0 items-center justify-between gap-2 rounded-[20px] bg-[#dcefe6] p-2.5 sm:mx-5 sm:gap-3">
        <div class="flex min-w-0 items-center gap-3">
            @if ($isWishlistConversation && $latestWishlistPhoto)
                <img src="{{ $latestWishlistPhoto->small_url }}" alt="{{ $latestWishlistProduct->product_name }}" class="size-[52px] shrink-0 rounded-[14px] object-cover">
            @elseif ($isWishlistConversation && $wishlist?->image)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($wishlist->image) }}" alt="{{ $wishlist->item_name }}" class="size-[52px] shrink-0 rounded-[14px] object-cover">
            @elseif (! $isWishlistConversation && $photo)
                <img src="{{ $photo->small_url }}" alt="{{ $product->product_name }}" class="size-[52px] shrink-0 rounded-[14px] object-cover">
            @else
                <span class="size-[52px] shrink-0 rounded-[14px] bg-[#c7e3d6]" aria-hidden="true"></span>
            @endif
            <div class="min-w-0">
                @if ($isWishlistConversation && $latestOffer)
                    <p class="truncate text-[12px] text-[#3f5249]">Wishlist: {{ $wishlist?->item_name }} · Budget Rp{{ number_format((float) $wishlist?->budget, 0, ',', '.') }}</p>
                    <p class="truncate text-[14px] font-extrabold text-[#1f2933]">{{ $latestWishlistItemName }}</p>
                    <p class="text-[13px] font-bold text-[#00523f]">{{ $latestOfferPriceLabel }} · Rp{{ number_format((float) $latestOffer->offered_price, 0, ',', '.') }}</p>
                @elseif ($isWishlistConversation)
                    <p class="text-[12px] text-[#3f5249]">Permintaan wishlist</p>
                    <p class="truncate text-[14px] font-extrabold text-[#1f2933]">{{ $wishlist?->item_name }}</p>
                    <p class="text-[13px] font-bold text-[#00523f]">Budget Rp{{ number_format((float) $wishlist?->budget, 0, ',', '.') }}</p>
                @else
                    <p class="text-[12px] text-[#3f5249]">Kamu sedang membahas produk ini</p>
                    <p class="truncate text-[14px] font-extrabold text-[#1f2933]">{{ $product?->product_name }}</p>
                    <p class="text-[13px] font-bold text-[#00523f]">Rp{{ number_format((float) $product?->price, 0, ',', '.') }}</p>
                @endif
            </div>
        </div>
        @if (! $isWishlistConversation && $product)
            <a href="{{ route('products.show', $product) }}" class="inline-flex h-10 shrink-0 items-center rounded-full bg-white px-3.5 text-[13px] font-bold text-[#00523f] transition hover:bg-[#f3f8f5]">Lihat produk ›</a>
        @endif
    </div>
    @endunless

    <div data-chat-thread data-conversation-id="{{ $active->conversation_id }}"
         data-messages-url="{{ route('chat.messages', $active) }}"
         data-store-url="{{ route('chat.store', $active) }}"
         data-me="{{ $me->user_id }}"
         data-last-id="{{ $lastId }}"
         data-offer-state="{{ $offerState }}"
         data-wishlist="{{ $isWishlistConversation ? 'true' : 'false' }}"
         class="min-h-0 min-w-0 flex-1 space-y-2.5 overflow-y-auto overscroll-contain px-3 py-4 sm:px-5 sm:py-5">
        <p class="mx-auto max-w-lg rounded-[18px] bg-[#f3f8f5] px-4 py-3 text-center text-[12px] leading-5 text-[#5b6770]">
            @if ($isWishlistConversation)
                Percakapan untuk wishlist {{ $wishlist?->item_name }}.<br>Diskusikan detail barang sebelum menyepakati transaksi.
            @else
                Percakapan dengan {{ $other?->name ?? 'Pengguna' }} dimulai.<br>{{ $active->isDirect() ? 'Sebutkan barang yang kamu maksud supaya tidak salah paham.' : 'Tanyakan ketersediaan dan detail produk sebelum membeli.' }}
            @endif
        </p>

        @if ($olderMessagesUrl)
            <a href="{{ $olderMessagesUrl }}" class="mx-auto flex h-10 w-fit items-center rounded-full bg-[#e4eee9] px-4 text-[13px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Muat pesan sebelumnya</a>
        @endif

        @foreach ($timeline as $entry)
            @if ($entry['type'] === 'offer_response')
                @include('chat._offer-response', ['offer' => $entry['item']])
                @continue
            @endif
            @php $mine = (int) $entry['item']->sender_id === (int) $me->user_id; @endphp
            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                @if ($entry['type'] === 'message')
                    <div id="pesan-{{ $entry['item']->message_id }}" class="w-fit max-w-[88%] sm:max-w-[75%]" data-message-id="{{ $entry['item']->message_id }}">
                        <div class="rounded-[20px] px-4 py-2.5 text-[14px] leading-6 break-words whitespace-pre-line {{ $mine ? 'rounded-br-[6px] bg-[#00523f] text-white' : 'rounded-bl-[6px] border border-[#e1ece6] bg-[#f3f8f5] text-[#1f2933]' }}">{{ $entry['item']->message_text }}</div>
                        <p class="mt-1 text-[11px] text-[#6b7a82] {{ $mine ? 'text-right' : '' }}">{{ $entry['item']->sent_at?->format('H.i') }}</p>
                    </div>
                @else
                    @php
                        $offer = $entry['item'];
                        $offerProduct = $offer->product ?? $product;
                        $offerItemName = $offer->offered_item_name ?? $offerProduct?->product_name ?? $wishlist?->item_name;
                        $statusLabel = match ($offer->status) {
                            'menunggu' => $mine ? 'Penawaran Terkirim' : 'Menunggu jawaban Anda',
                            'diterima' => $isWishlistConversation ? 'Disepakati' : 'Diterima',
                            'ditolak' => 'Ditolak',
                            default => 'Tidak aktif',
                        };
                        $offerPriceLabel = match ($offer->status) {
                            'menunggu' => 'Harga yang ditawarkan',
                            'diterima' => 'Harga disepakati',
                            'ditolak' => 'Harga penawaran yang ditolak',
                            default => 'Harga penawaran',
                        };
                    @endphp
                    <div class="w-full min-w-0 max-w-[92%] sm:max-w-[75%]" data-offer-id="{{ $offer->negotiation_id }}">
                        <div class="rounded-[22px] border border-[#e1ece6] bg-white p-2">
                            <div class="min-w-0 rounded-[18px] bg-[#f3f8f5] p-3 sm:p-4">
                                <p class="text-[12px] font-bold text-[#00523f]">{{ $isWishlistConversation ? 'Penawaran barang wishlist' : 'Penawaran harga' }}</p>
                                @if ($isWishlistConversation)
                                    <p class="mt-1 text-[14px] font-bold text-[#1f2933]">{{ $offerItemName }}</p>
                                    @if ($offerProduct)
                                        <p class="mt-2 text-[12px] text-[#5b6770]">Harga barang saat ditawarkan: <span class="line-through">Rp{{ number_format((float) $offerProduct->price, 0, ',', '.') }}</span></p>
                                    @else
                                        <p class="mt-2 text-[12px] text-[#5b6770]">Budget wishlist: Rp{{ number_format((float) $wishlist?->budget, 0, ',', '.') }}</p>
                                    @endif
                                    <p class="mt-1 text-[14px] font-extrabold text-[#00523f]">{{ $offerPriceLabel }} · Rp{{ number_format((float) $offer->offered_price, 0, ',', '.') }}</p>
                                @else
                                    <p class="mt-2 flex items-baseline gap-2">
                                        @if ($offerProduct)
                                            <span class="text-[13px] text-[#6b7a82] line-through">Rp{{ number_format((float) $offerProduct->price, 0, ',', '.') }}</span>
                                        @endif
                                        <span class="text-[22px] font-extrabold text-[#00523f]">Rp{{ number_format((float) $offer->offered_price, 0, ',', '.') }}</span>
                                    </p>
                                @endif
                                <div class="mt-3 border-t border-[#d6e6de] pt-3">
                                    @if ($isWishlistConversation && ! $iAmSeller && $offer->status === 'menunggu')
                                        <div class="flex flex-wrap gap-2">
                                            @if ($wishlistIsOpen && (($offer->product_id === null && $offer->offered_item_name) || ($offerProduct && $offerProduct->status === 'tersedia' && $offerProduct->stock > 0)))
                                                <form method="POST" action="{{ route('wishlist-deals.accept', $offer) }}">
                                                    @csrf
                                                    <button type="submit" class="min-h-11 max-w-full cursor-pointer rounded-full bg-[#00523f] px-5 py-2 text-left text-[14px] font-bold leading-5 text-white transition hover:bg-[#006c52]">Setujui &amp; lanjut transaksi</button>
                                                </form>
                                            @else
                                                <p class="self-center text-[12px] text-[#5b6770]">Wishlist atau barang ini sudah tidak aktif.</p>
                                            @endif
                                            <form method="POST" action="{{ route('wishlist-deals.reject', $offer) }}">
                                                @csrf
                                                <button type="submit" class="min-h-11 cursor-pointer rounded-full border-[1.5px] border-[#e8c9c9] bg-white px-5 py-2 text-[14px] font-bold text-[#a12b2b] hover:bg-[#fdf3f3]">Tolak</button>
                                            </form>
                                        </div>
                                    @elseif (! $isWishlistConversation && $iAmSeller && $offer->status === 'menunggu' && $product?->status === 'tersedia')
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('negotiations.accept', $offer) }}">
                                                @csrf
                                                <button type="submit" class="min-h-11 cursor-pointer rounded-full bg-[#00523f] px-5 py-2 text-[14px] font-bold text-white hover:bg-[#006c52]">Terima</button>
                                            </form>
                                            <form method="POST" action="{{ route('negotiations.reject', $offer) }}">
                                                @csrf
                                                <button type="submit" class="min-h-11 cursor-pointer rounded-full border-[1.5px] border-[#e8c9c9] bg-white px-5 py-2 text-[14px] font-bold text-[#a12b2b] hover:bg-[#fdf3f3]">Tolak</button>
                                            </form>
                                        </div>
                                    @else
                                        <p class="text-[13px] font-bold text-[#00523f]">{{ $statusLabel }}</p>
                                        @if ($isWishlistConversation && ! $iAmSeller && $offer->status === 'diterima')
                                            <a href="{{ $offer->product_id ? route('transactions.create', ['product' => $offerProduct, 'negotiation_id' => $offer]) : route('transactions.create-wishlist', $offer) }}" class="mt-2 inline-flex min-h-11 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-5 py-2 text-[14px] font-bold text-white hover:brightness-110">Lanjut ke checkout COD</a>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                        <p class="mt-1 text-[11px] text-[#6b7a82] {{ $mine ? 'text-right' : '' }}">{{ $offer->created_at?->format('H.i') }}</p>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    @error('offered_price')
        <p class="border-t border-[#e1ece6] bg-[#fdf6f6] px-4 py-3.5 text-center text-[14px] text-[#9b3434]" role="alert">{{ $message }}</p>
    @enderror

    @if ($isWishlistConversation && $iAmSeller)
        <section class="border-t border-[#e1ece6] bg-[#f8fbf9] px-3 py-3 sm:px-5" aria-label="Tawarkan barang untuk wishlist">
            @if (! $wishlistIsOpen)
                <p class="text-[13px] text-[#5b6770]">Wishlist ini sudah tidak aktif.</p>
            @elseif ($active->negotiations->contains('status', 'menunggu'))
                <p class="text-[13px] text-[#5b6770]">Tawaranmu sedang menunggu jawaban pemilik wishlist.</p>
            @elseif ($active->negotiations->contains('status', 'diterima'))
                <p class="text-[13px] text-[#5b6770]">Kesepakatan sudah dibuat untuk wishlist ini.</p>
            @else
                <form data-wishlist-offer-form method="POST" action="{{ route('wishlist-deals.store', $active) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    {{-- Diisi chat.js dengan pesan yang sudah diketik di kolom chat. --}}
                    <input type="hidden" name="message_text">
                    <label class="min-w-0 flex-1 text-[13px] font-bold text-[#1f2933] sm:min-w-[180px]">
                        Nama barang yang ditawarkan
                        <input type="text" value="{{ $wishlist?->item_name }}" readonly class="mt-1 h-11 w-full rounded-full border-0 bg-[#e4eee9] px-4 text-[14px] text-[#1f2933]">
                    </label>
                    <label class="w-full text-[13px] font-bold text-[#1f2933] sm:w-44">
                        Harga yang ditawarkan (Rp)
                        <input type="text" name="offered_price" inputmode="numeric" autocomplete="off" data-rupiah data-rupiah-min="1" data-rupiah-max="9999999999" required value="{{ \App\Support\Rupiah::format(old('offered_price', (int) $wishlist?->budget)) }}" class="mt-1 h-11 w-full rounded-full border-2 border-transparent bg-white px-4 text-[14px] text-[#1f2933] outline-none focus:border-[#00523f]">
                    </label>
                    <button type="submit" class="h-11 w-full cursor-pointer rounded-full bg-[#00523f] px-5 text-[14px] font-bold text-white hover:bg-[#006c52] sm:w-auto">Kirim penawaran</button>
                </form>
            @endif
        </section>

@if ($other)
    @include('chat._report-user-modal')
@endif
    @endif

    @if ($blockState)
        <div class="border-t border-[#e1ece6] bg-[#fdf6f6] px-4 py-3.5 text-center text-[14px] text-[#9b3434]" role="status">
            @if ($blockState === 'saya')
                Kamu memblokir {{ $other?->name }}. Buka blokir lewat tombol ⋮ di atas untuk mengirim pesan lagi.
            @else
                Kamu tidak bisa membalas percakapan ini.
            @endif
        </div>
    @else
        <form data-chat-form action="{{ route('chat.store', $active) }}" method="POST" class="border-t border-[#e1ece6] bg-white px-3 py-3">
            @csrf
            <div class="flex items-center gap-2">
                <label class="min-w-0 flex-1">
                    <span class="sr-only">Tulis pesan</span>
                    <input type="text" name="message_text" value="{{ old('message_text') }}" maxlength="1000" autocomplete="off" required placeholder="Tulis pesan..." class="h-12 w-full rounded-full border-2 border-transparent bg-[#e4eee9] px-5 text-[15px] text-[#1f2933] outline-none placeholder:text-[#6b7a82] focus:border-[#00523f] focus:bg-white">
                </label>
                <button type="submit" aria-label="Kirim pesan" class="flex size-12 shrink-0 cursor-pointer items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-white transition hover:brightness-110 disabled:opacity-60">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                    <span class="sr-only">Kirim</span>
                </button>
            </div>
        </form>
    @endif
</section>
@if ($other)
    @include('chat._report-user-modal')
@endif
