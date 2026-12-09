@props(['product'])

<a href="{{ route('products.show', $product) }}" class="group flex h-full flex-col rounded-[24px] border border-[#e1ece6] bg-white p-2 font-jakarta text-[#1f2933] shadow-[0_6px_18px_rgba(0,47,35,0.05)] transition hover:border-[#00523f]/30 hover:shadow-[0_12px_28px_rgba(0,47,35,0.10)] focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-[#0b8f6c] sm:p-2.5">
    <div class="relative aspect-[4/3] overflow-hidden rounded-[16px] bg-[#e4eee9] sm:rounded-[18px]">
        @if ($product->media->isNotEmpty())
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->media->first()->media_url) }}" alt="{{ $product->product_name }}" loading="lazy" class="size-full object-cover transition duration-300 group-hover:scale-[1.03]">
        @else
            <div class="flex size-full items-center justify-center text-[#00382a]/35" aria-label="Foto belum tersedia">
                <svg class="size-11" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <path d="M8 11.5A3.5 3.5 0 0 1 11.5 8h25a3.5 3.5 0 0 1 3.5 3.5v25a3.5 3.5 0 0 1-3.5 3.5h-25A3.5 3.5 0 0 1 8 36.5v-25Z" stroke="currentColor" stroke-width="2.5"/>
                    <circle cx="18" cy="18" r="3" stroke="currentColor" stroke-width="2.5"/>
                    <path d="m10 33 9-9 6 6 4-4 9 9" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"/>
                </svg>
            </div>
        @endif
        @if ($product->condition)
            <span class="absolute left-2 top-2 rounded-full bg-white/92 px-2.5 py-1 text-[11px] font-bold text-[#00382a] sm:left-2.5 sm:top-2.5 sm:text-[12px]">{{ $product->condition }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1 px-1 pb-1 pt-2.5 sm:gap-1.5 sm:px-1.5 sm:pt-3">
        <p class="line-clamp-2 min-h-10 break-words text-[14px] font-semibold leading-5 sm:min-h-11 sm:text-[15px] sm:leading-[22px]">{{ $product->product_name }}</p>
        <span data-product-category="{{ $product->category?->category_name ?? 'Lainnya' }}" class="truncate text-[12px] font-medium text-[#5b6770]">{{ $product->category?->category_name ?? 'Lainnya' }}</span>
        <p class="text-[17px] font-extrabold text-[#00523f] sm:text-[19px]">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
        <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5 pt-1.5 text-[11px] text-[#5b6770] sm:text-[13px]">
            @if ($product->seller?->campus)
                <span class="rounded-full bg-[#dcefe6] px-2 py-0.5 font-bold text-[#00523f] sm:px-2.5 sm:py-1">{{ $product->seller->campus }}</span>
            @endif
            <span>{{ $product->is_negotiable ? 'Bisa nego' : 'Harga pas' }}</span>
        </div>
    </div>
</a>
