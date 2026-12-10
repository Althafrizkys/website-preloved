{{-- Kartu pengingat COD H-1 (gaya tiket) untuk halaman /notifikasi. --}}
@php
    $when = $notification->transaction?->scheduled_at;
    $dayLabel = match (true) {
        $when === null => 'COD',
        $when->isToday() => 'HARI INI',
        $when->isTomorrow() => 'BESOK',
        default => strtoupper($when->locale('id')->translatedFormat('j M')),
    };
@endphp

<article
    data-notification-item
    data-id="{{ $notification->notification_id }}"
    data-role="{{ $notification->effective_role }}"
    data-type="transaksi"
    data-read="{{ $notification->is_read ? 'true' : 'false' }}"
    class="relative flex overflow-hidden rounded-[24px] border border-[#e1ece6] {{ $notification->is_read ? 'bg-white' : 'bg-[#f0f8f4]' }}"
>
    <div class="flex w-[88px] shrink-0 flex-col items-center justify-center bg-[#00523f] px-2 py-4 text-center text-white sm:w-[104px]">
        <span class="text-[11px] font-bold tracking-wide text-[#b7f0dc]">{{ $dayLabel }}</span>
        <span class="text-[24px] leading-tight font-extrabold sm:text-[28px]">{{ $when?->format('H.i') ?? '—' }}</span>
        @if ($when)
            <span class="text-[11px] text-[#d9f3e9]">{{ $when->locale('id')->translatedFormat('D, j M') }}</span>
        @endif
    </div>

    @unless ($notification->is_read)
        <span data-unread-dot class="absolute top-3 right-3 size-3 rounded-full bg-[#0b8f6c]" aria-label="Belum dibaca"></span>
    @endunless

    <div class="min-w-0 flex-1 p-4 sm:p-5">
        <h2 class="pr-5 text-[15px] leading-snug font-extrabold text-[#1f2933] sm:text-[16px]">{{ $notification->title }}</h2>
        <p class="mt-0.5 line-clamp-2 text-[14px] leading-snug text-[#3f5249]">{{ $notification->message }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <a href="{{ $notification->target_url }}" data-chat-link data-notification-id="{{ $notification->notification_id }}"
                class="inline-flex h-10 items-center justify-center rounded-full px-4 text-[13px] font-bold transition {{ $notification->is_read ? 'bg-[#e4eee9] text-[#00523f] hover:bg-[#d6e6de]' : 'bg-[#00523f] text-white hover:bg-[#006c52]' }}">Lihat pesanan</a>
            @if ($notification->transaction_id)
                <a href="{{ route('transactions.chat', $notification->transaction_id) }}" data-chat-link data-notification-id="{{ $notification->notification_id }}"
                    class="inline-flex h-10 items-center justify-center rounded-full bg-white px-4 text-[13px] font-bold text-[#00523f] shadow-[inset_0_0_0_1.5px_#00523f] transition hover:bg-[#f3f8f5]">Chat {{ $notification->effective_role === 'penjual' ? 'pembeli' : 'penjual' }}</a>
            @endif
            <span class="text-[12px] text-[#6b7a82]">{{ $notification->time_ago }}</span>
        </div>
    </div>
</article>
