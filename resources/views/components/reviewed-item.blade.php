@props(['item'])

@php
    $product = $item->product;
    // Barang yang diarsipkan atau dihapus admin tetap disebut namanya, tapi foto dan tautannya tidak dibuka lagi.
    $canView = $product && \Illuminate\Support\Facades\Gate::allows('view', $product);
    $wishlistImage = $item->wishlistRequest?->image;
    $photo = match (true) {
        $canView => $product->media->first()?->small_url,
        ! $product && $wishlistImage => \Illuminate\Support\Facades\Storage::disk('public')->url($wishlistImage),
        default => null,
    };
    $tag = $canView ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($canView) href="{{ route('products.show', $product) }}" @endif class="mt-3 flex items-center gap-3 rounded-[16px] bg-[#f3f8f5] p-2 pr-3.5 {{ $canView ? 'transition hover:bg-[#e4eee9] focus-visible:outline-2 focus-visible:outline-[#00523f]' : '' }}">
    <span class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-[12px] bg-[#dcefe6] text-[#00382a]/35">
        @if ($photo)
            <img src="{{ $photo }}" alt="" loading="lazy" class="size-full object-cover">
        @else
            <svg class="size-6" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="32" height="32" rx="4"/><circle cx="18" cy="18" r="3"/><path d="m10 33 9-9 6 6 4-4 9 9"/></svg>
        @endif
    </span>
    <span class="min-w-0 flex-1">
        <span class="block text-[12px] text-[#5b6770]">{{ $item->wishlist_request_id ? 'Barang dari wishlist' : 'Barang' }}</span>
        <span class="line-clamp-2 text-[14px] leading-5 font-bold break-words text-[#1f2933]">{{ $item->item_name_snapshot ?? $product?->product_name ?? 'Barang' }}</span>
    </span>
</{{ $tag }}>
