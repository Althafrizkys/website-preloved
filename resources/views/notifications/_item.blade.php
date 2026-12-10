@props(['notification'])

<div
    data-notification-item
    data-id="{{ $notification->notification_id }}"
    data-role="{{ $notification->effective_role }}"
    data-read="{{ $notification->is_read ? 'true' : 'false' }}"
    class="group relative flex gap-3 rounded-[18px] py-3 pr-8 pl-3 transition {{ $notification->is_read ? 'bg-white hover:bg-[#f3f8f5]' : 'bg-[#f3f8f5] hover:bg-[#e8f2ed]' }}"
>
    @if (! $notification->is_read)
        <span data-unread-dot class="absolute top-4 right-3 size-2.5 rounded-full bg-[#0b8f6c]"></span>
    @endif

    @if ($notification->isCodReminder())
        {{-- Pengingat COD: tiket mini berisi jam --}}
        @php
            $codAt = $notification->transaction?->scheduled_at;
        @endphp
        <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-[14px] bg-[#00523f] text-white">
            <span class="text-[8px] leading-none font-bold text-[#b7f0dc]">{{ $codAt?->isToday() ? 'HARI INI' : 'BESOK' }}</span>
            <span class="text-[13px] leading-tight font-extrabold">{{ $codAt?->format('H.i') ?? 'COD' }}</span>
        </div>
    @else
        <div class="size-12 shrink-0 overflow-hidden rounded-[14px] bg-[#dcefe6]">
            @if ($notification->product_cover_url)
                <img src="{{ $notification->product_cover_url }}" alt="" class="size-full object-cover">
            @else
                <div class="flex size-full items-center justify-center text-[#5b8f7a]">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m7.5 4.27 9 5.15M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                        <path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>
                    </svg>
                </div>
            @endif
        </div>
    @endif

    <div class="min-w-0 flex-1">
        <h4 class="text-[14px] leading-snug font-extrabold text-[#00382a]">
            {{-- Seluruh kartu bisa diklik lewat tautan ini --}}
            <a
                href="{{ $notification->target_url }}"
                data-chat-link
                data-notification-id="{{ $notification->notification_id }}"
                class="outline-none after:absolute after:inset-0 after:rounded-[18px] focus-visible:after:ring-2 focus-visible:after:ring-[#00523f]"
            >{{ $notification->title }}</a>
        </h4>
        @if ($notification->message)
            <p class="mt-0.5 line-clamp-2 text-[13px] leading-snug text-[#3f5249]">{{ $notification->message }}</p>
        @elseif ($notification->display_offered_price)
            <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[13px]">
                @if ($notification->display_original_price)
                    <span class="text-[#5b6770] line-through">Rp {{ number_format($notification->display_original_price, 0, ',', '.') }}</span>
                @endif
                <span class="font-bold text-[#00523f]">Rp {{ number_format($notification->display_offered_price, 0, ',', '.') }}</span>
            </p>
        @endif
        <p class="mt-1 text-[12px] text-[#5b6770]">{{ $notification->time_ago }}</p>
    </div>
</div>
