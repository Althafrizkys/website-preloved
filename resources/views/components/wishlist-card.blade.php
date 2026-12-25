@props(['wishlist', 'isOwner' => false, 'showUser' => false])

@php
    $isOpen = $wishlist->isOpen();
    $daysLeft = $isOpen && $wishlist->expired_at ? (int) ceil(now()->floatDiffInDays($wishlist->expired_at)) : null;
@endphp

<article class="kartu-muncul flex h-full flex-col rounded-[24px] border border-[#e1ece6] bg-white p-2 font-jakarta text-[#1f2933] shadow-[0_6px_18px_rgba(0,47,35,0.05)] transition motion-safe:hover:-translate-y-1 hover:shadow-[0_12px_28px_rgba(0,47,35,0.10)] sm:p-2.5">
    <div class="relative aspect-[4/3] overflow-hidden rounded-[16px] bg-[#e4eee9] sm:rounded-[18px]">
        @if ($wishlist->image)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($wishlist->image) }}" alt="{{ $wishlist->item_name }}" loading="lazy" class="size-full object-cover">
        @else
            <div class="flex size-full items-center justify-center text-[#00382a]/35" aria-label="Foto belum tersedia">
                <svg class="size-11" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <path d="M8 11.5A3.5 3.5 0 0 1 11.5 8h25a3.5 3.5 0 0 1 3.5 3.5v25a3.5 3.5 0 0 1-3.5 3.5h-25A3.5 3.5 0 0 1 8 36.5v-25Z" stroke="currentColor" stroke-width="2.5"/>
                    <circle cx="18" cy="18" r="3" stroke="currentColor" stroke-width="2.5"/>
                    <path d="m10 33 9-9 6 6 4-4 9 9" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"/>
                </svg>
            </div>
        @endif

        @if ($daysLeft !== null)
            <span class="absolute top-2 left-2 rounded-full px-2.5 py-1 text-[11px] font-bold sm:top-2.5 sm:left-2.5 sm:text-[12px] {{ $daysLeft <= 3 ? 'bg-[#fff3d6] text-[#7a5600]' : 'bg-white/92 text-[#00382a]' }}">
                {{ $daysLeft <= 1 ? 'Berakhir hari ini' : $daysLeft.' hari lagi' }}
            </span>
        @elseif ($isOwner && ! $isOpen)
            <span class="absolute top-2 left-2 rounded-full bg-[#3f5249] px-2.5 py-1 text-[12px] font-bold text-white capitalize sm:top-2.5 sm:left-2.5">{{ $wishlist->status === 'aktif' ? 'Kedaluwarsa' : $wishlist->status }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1.5 px-1 pt-2.5 pb-1 sm:px-1.5 sm:pt-3">
        <p class="line-clamp-2 min-h-10 text-[14px] leading-5 font-bold break-words sm:min-h-11 sm:text-[15px] sm:leading-[22px]">{{ $wishlist->item_name }}</p>

        <div class="flex flex-wrap gap-1">
            @if ($wishlist->condition)
                <span class="rounded-full bg-[#dcefe6] px-2.5 py-0.5 text-[11px] font-bold text-[#00523f] sm:text-[12px]">{{ $wishlist->condition }}</span>
            @endif
            <span class="max-w-full truncate rounded-full bg-[#e4eee9] px-2.5 py-0.5 text-[11px] font-semibold text-[#1f2933] sm:text-[12px]">{{ $wishlist->category?->category_name ?? 'Lainnya' }}</span>
        </div>

        <p class="mt-1 text-[12px] text-[#5b6770]">Budget</p>
        <p class="-mt-1 text-[17px] font-extrabold text-[#00523f] sm:text-[19px]">Rp {{ number_format((float) $wishlist->budget, 0, ',', '.') }}</p>
        <p class="text-[12px] text-[#6b7a82]">{{ $wishlist->expired_at ? 'Berlaku sampai '.$wishlist->expired_at->format('d/m/Y') : 'Berlaku selamanya' }}</p>

        @if ($showUser && $wishlist->user)
            <a href="{{ route('store.show', $wishlist->user) }}" class="mt-auto flex min-h-11 items-center gap-2 border-t border-dashed border-[#d5e2db] pt-2.5 transition hover:opacity-80">
                <x-avatar :user="$wishlist->user" size="size-8" text="text-[13px]" />
                <span class="min-w-0 text-[13px]">
                    <span class="block truncate font-bold">{{ $wishlist->user->name }}</span>
                    <span class="block truncate text-[12px] text-[#5b6770]">{{ $wishlist->user->campus }} · Lihat profil</span>
                </span>
            </a>
            @if (! $isOwner && $isOpen)
                @auth
                    <form method="POST" action="{{ route('chat.wishlist.start', $wishlist) }}" class="mt-1.5">
                        @csrf
                        <button type="submit" class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-full bg-[#00523f] px-3 text-[13px] font-bold text-white transition hover:bg-[#006c52] sm:text-[14px]">Chat pemilik wishlist</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="mt-1.5 inline-flex h-11 w-full items-center justify-center rounded-full bg-[#00523f] px-3 text-[13px] font-bold text-white transition hover:bg-[#006c52] sm:text-[14px]">Chat pemilik wishlist</a>
                @endauth
            @endif
        @endif

        @if ($isOwner)
            <div class="mt-auto grid grid-cols-2 gap-1.5 pt-2.5">
                <a href="{{ route('wishlist.edit', $wishlist) }}" class="inline-flex h-10 items-center justify-center rounded-full bg-[#e4eee9] text-[13px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Edit</a>
                <form method="POST" action="{{ route('wishlist.destroy', $wishlist) }}" data-confirm="Hapus permintaan barang ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="h-10 w-full cursor-pointer rounded-full border-[1.5px] border-[#e8c9c9] bg-white text-[13px] font-bold text-[#a12b2b] transition hover:bg-[#fdf3f3]">Hapus</button>
                </form>
            </div>
        @endif
    </div>
</article>
