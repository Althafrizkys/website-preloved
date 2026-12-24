@props(['user', 'tab', 'isOwner' => false, 'counts' => []])

@php
    $url = fn (string $key) => $isOwner
        ? route('profile.me', ['tab' => $key])
        : route('store.show', ['user' => $user, 'tab' => $key]);

    $tabs = [
        'shop' => ['Barang dijual', $counts['shop'] ?? 0],
        'wishlist' => ['Wishlist', $counts['wishlist'] ?? 0],
        'reviews' => ['Ulasan', $counts['reviews'] ?? 0],
    ];

    // Favorit bersifat pribadi: hanya tampil di profil sendiri.
    if ($isOwner) {
        $tabs = array_slice($tabs, 0, 2, true) + ['favorit' => ['Favorit', $counts['favorit'] ?? 0]] + array_slice($tabs, 2, null, true);
    }
@endphp

<nav class="mx-auto mt-7 flex w-fit max-w-full gap-1 overflow-x-auto rounded-full bg-[#e4eee9] p-1.5" aria-label="Tab profil" data-swap-region="tab">
    @foreach ($tabs as $key => [$label, $count])
        <a href="{{ $url($key) }}" data-swap-link @if ($tab === $key) aria-current="page" style="view-transition-name: tab-profil" @endif
           class="flex h-11 shrink-0 items-center gap-1.5 rounded-full px-3 text-[13px] font-bold whitespace-nowrap transition sm:gap-2 sm:px-5 sm:text-[14px] {{ $tab === $key ? 'bg-[#00523f] text-white' : 'text-[#1f2933] hover:bg-white/60' }}">
            {{ $label }}
            <span class="rounded-full px-1.5 py-0.5 text-[11px] sm:px-2 sm:text-[12px] {{ $tab === $key ? 'bg-white/20' : 'bg-white' }}">{{ $count }}</span>
        </a>
    @endforeach
</nav>
