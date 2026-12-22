@php
    $me = auth()->user();
    $other = (int) $conversation->buyer_id === (int) $me->user_id ? $conversation->seller : $conversation->buyer;
    $last = $conversation->latestMessage;
    $isActive = $active && (int) $active->conversation_id === (int) $conversation->conversation_id;
@endphp
<a href="{{ route('chat.show', array_filter(['conversation' => $conversation, 'filter' => $filter !== 'semua' ? $filter : null, 'q' => $search !== '' ? $search : null])) }}"
   class="flex gap-3 rounded-[20px] p-3 transition {{ $isActive ? 'bg-[#dcefe6]' : 'hover:bg-[#f3f8f5]' }}">
    @include('chat._avatar', ['user' => $other, 'size' => 'size-11'])
    <div class="min-w-0 flex-1">
        <div class="flex items-baseline justify-between gap-2">
            <p class="truncate text-[14px] font-bold text-[#1f2933]">{{ $other?->name ?? 'Pengguna' }}</p>
            @if ($last)
                <p class="shrink-0 text-[12px] text-[#6b7a82]">{{ $last->sent_at?->format('H.i') }}</p>
            @endif
        </div>
        <p class="truncate text-[12px] font-semibold text-[#00523f]">{{ $conversation->product?->product_name ?? $conversation->wishlistRequest?->item_name ?? 'Chat dari profil' }}</p>
        <div class="mt-0.5 flex items-center justify-between gap-2">
        <p class="truncate text-[13px] text-[#5b6770]">
            @if ($last)
                {{ (int) $last->sender_id === (int) $me->user_id ? 'Anda: ' : '' }}{{ $last->message_text }}
            @else
                Belum ada pesan
            @endif
        </p>
        @if (($conversation->unread_count ?? 0) > 0 && ! $isActive)
            <span class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#00523f] px-1.5 text-[11px] font-extrabold text-white">{{ $conversation->unread_count > 9 ? '9+' : $conversation->unread_count }}</span>
        @endif
        </div>
    </div>
</a>