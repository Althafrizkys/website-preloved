{{-- Pesan otomatis di chat saat penjual menerima atau menolak nego. Dipanggil dari chat/_thread. --}}
@php
    $accepted = $offer->status === 'diterima';
    $price = 'Rp'.number_format((float) $offer->offered_price, 0, ',', '.');
    $otherName = $other?->name ?? 'Pengguna';
    $canBuy = $product?->status === 'tersedia' && $product->stock > 0;
    $canUseOffer = $accepted && $canBuy && (int) $agreedOffer?->negotiation_id === (int) $offer->negotiation_id;
    $canOfferAgain = ! $accepted && $canBuy && $product->is_negotiable && (int) $latestOffer->negotiation_id === (int) $offer->negotiation_id;
    $text = match (true) {
        $accepted && $iAmSeller => 'Kamu menerima tawaran '.$price.' dari '.$otherName.'.'.($canUseOffer ? ' Tinggal tunggu pembeli membuat pesanan.' : ''),
        $accepted => $otherName.' menerima tawaranmu '.$price.'.'.($canUseOffer ? ' Lanjutkan pesanan dengan harga ini.' : ''),
        $iAmSeller => 'Kamu menolak tawaran '.$price.' dari '.$otherName.'.',
        default => $otherName.' menolak tawaranmu '.$price.'.'.($canOfferAgain ? ' Kamu bisa menawar lagi dengan harga lain.' : ''),
    };
@endphp
<div data-offer-response="{{ $offer->status }}" class="mx-auto flex w-full max-w-md flex-col items-center rounded-[22px] px-4 py-4 text-center {{ $accepted ? 'bg-[#dcefe6]' : 'bg-[#fdecec]' }}">
    <span class="flex size-9 items-center justify-center rounded-full text-white {{ $accepted ? 'bg-[#00523f]' : 'bg-[#a12b2b]' }}" aria-hidden="true">
        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $accepted ? 'm5 12.5 4.5 4.5L19 7.5' : 'M18 6 6 18M6 6l12 12' }}"/></svg>
    </span>
    <p class="mt-2 text-[15px] font-extrabold {{ $accepted ? 'text-[#00382a]' : 'text-[#8a2323]' }}">{{ $accepted ? 'Nego diterima' : 'Nego ditolak' }}</p>
    <p class="mt-0.5 text-[13px] leading-5 text-[#3f5249]">{{ $text }}</p>
    @if (! $iAmSeller && $canUseOffer)
        <a href="{{ route('transactions.create', ['product' => $product, 'negotiation_id' => $offer->negotiation_id]) }}" class="mt-3 inline-flex min-h-11 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-5 py-2 text-[14px] font-bold text-white hover:brightness-110">Beli dengan harga nego</a>
    @elseif (! $iAmSeller && $canOfferAgain)
        <a href="{{ route('products.show', ['product' => $product, 'nego' => 'open']) }}" class="mt-3 inline-flex min-h-11 items-center rounded-full bg-white px-5 py-2 text-[14px] font-bold text-[#a12b2b] hover:bg-[#fdf6f6]">Tawar lagi</a>
    @endif
    <p class="mt-2 text-[11px] text-[#5b6770]">{{ $offer->responded_at->format('H.i') }}</p>
</div>
