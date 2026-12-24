{{-- Kartu notifikasi untuk halaman /notifikasi (popup navbar memakai notifications._item). --}}
@if ($notification->isCodReminder())
    @include('notifications._cod-ticket', ['notification' => $notification])
@else
@php
    $isFavorite = $notification->notification_type === 'favorit';
    $isOffer = ! $isFavorite && $notification->notification_type !== 'transaksi';
    $kind = $isFavorite ? 'favorit' : ($isOffer ? 'negosiasi' : 'transaksi');
    $actionLabel = match ($kind) {
        'favorit' => 'Lihat barang',
        'negosiasi' => $notification->effective_role === 'penjual' ? 'Buka tawaran' : 'Lihat tawaran',
        default => 'Lihat pesanan',
    };
    $tone = match ($kind) {
        'favorit' => ['bar' => 'shadow-[inset_5px_0_0_#d6455d]', 'icon' => 'bg-[#fdecec] text-[#d6455d]'],
        'negosiasi' => ['bar' => 'shadow-[inset_5px_0_0_#f5b301]', 'icon' => 'bg-[#fff3d6] text-[#7a5600]'],
        default => ['bar' => 'shadow-[inset_5px_0_0_#00523f]', 'icon' => 'bg-[#dcefe6] text-[#00523f]'],
    };
@endphp

<article
    data-notification-item
    data-id="{{ $notification->notification_id }}"
    data-role="{{ $notification->effective_role }}"
    data-type="{{ $kind }}"
    data-read="{{ $notification->is_read ? 'true' : 'false' }}"
    class="kartu-muncul relative flex flex-wrap items-center gap-3.5 rounded-[24px] border border-[#e1ece6] p-4 sm:flex-nowrap sm:gap-4 sm:p-5 {{ $tone['bar'] }} {{ $notification->is_read ? 'bg-white' : 'bg-[#f0f8f4]' }}"
>
    <div class="relative shrink-0">
        @if ($notification->product_cover_url)
            <img src="{{ $notification->product_cover_url }}" alt="{{ $notification->product_name }}" class="size-12 rounded-full object-cover">
        @else
            <span class="flex size-12 items-center justify-center rounded-full {{ $tone['icon'] }}" aria-hidden="true">
                @if ($isFavorite)
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.8 8.8c0 5.2-8.8 10.1-8.8 10.1S3.2 14 3.2 8.8A4.3 4.3 0 0 1 12 6.7a4.3 4.3 0 0 1 8.8 2.1Z"/></svg>
                @elseif ($isOffer)
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                @else
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3.5h9l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z"/><path d="M9 12h6M9 16h6"/></svg>
                @endif
            </span>
        @endif
        @unless ($notification->is_read)
            <span data-unread-dot class="absolute -top-0.5 -right-0.5 size-3.5 rounded-full border-2 border-white bg-[#0b8f6c]" aria-label="Belum dibaca"></span>
        @endunless
    </div>

    <div class="min-w-0 flex-1 basis-[calc(100%-4.5rem)] sm:basis-auto">
        <h2 class="text-[15px] leading-snug font-extrabold text-[#1f2933] sm:text-[16px]">{{ $notification->title }}</h2>
        @if ($notification->message)
            <p class="mt-0.5 line-clamp-2 text-[14px] leading-snug text-[#3f5249]">{{ $notification->message }}</p>
        @else
            <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[14px]">
                <span class="text-[#3f5249]">{{ $notification->product_name }}</span>
                @if ($notification->display_original_price)
                    <span class="text-[#6b7a82] line-through">Rp {{ number_format($notification->display_original_price, 0, ',', '.') }}</span>
                @endif
                @if ($notification->display_offered_price)
                    <span class="font-extrabold text-[#00523f]">Rp {{ number_format($notification->display_offered_price, 0, ',', '.') }}</span>
                @endif
            </p>
        @endif
        <p class="mt-1 text-[12px] text-[#6b7a82]">{{ $notification->time_ago }}</p>
    </div>

    <a
        href="{{ $notification->target_url }}"
        data-chat-link
        data-notification-id="{{ $notification->notification_id }}"
        class="inline-flex h-11 w-full shrink-0 items-center justify-center rounded-full px-5 sm:ml-auto sm:w-auto text-[14px] font-bold transition {{ $notification->is_read ? 'bg-[#e4eee9] text-[#00523f] hover:bg-[#d6e6de]' : 'bg-[#00523f] text-white hover:bg-[#006c52]' }}"
    >{{ $actionLabel }}</a>
</article>
@endif
