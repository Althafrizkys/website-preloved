@props(['user', 'isOwner' => false, 'ratingAvg' => 0, 'ratingTotal' => 0, 'counts' => []])

@php
    $campusNames = [
        'UNSIKA' => 'Universitas Singaperbangsa Karawang',
        'UBP' => 'Universitas Buana Perjuangan Karawang',
    ];
    $stat = 'min-w-[110px] rounded-[20px] border border-[#e1ece6] bg-white px-4 py-3 text-center';
@endphp

<section class="flex flex-col items-center text-center">
    <span class="rounded-full shadow-[0_0_0_5px_#fff,0_0_0_8px_#b7f0dc]">
        <x-avatar :user="$user" size="size-24 sm:size-[112px]" text="text-4xl sm:text-5xl" />
    </span>
    <h1 class="mt-4 max-w-full truncate text-[26px] leading-tight font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[30px]">{{ $user->name }}</h1>
    <p class="mt-1 text-[14px] text-[#5b6770] sm:text-[15px]">
        {{ $campusNames[$user->campus] ?? $user->campus }}@if ($user->cohort) · Angkatan {{ $user->cohort }}@endif
    </p>

    <div class="mt-5 flex flex-wrap justify-center gap-2.5">
        <div class="{{ $stat }}">
            <p class="flex items-center justify-center gap-1 text-[20px] leading-tight font-extrabold">
                {{ $ratingTotal > 0 ? number_format($ratingAvg, 1, ',', '.') : '0' }}
                <svg class="size-[18px] text-[#f5b301]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
            </p>
            <p class="text-[12px] text-[#5b6770]">{{ $ratingTotal }} Ulasan</p>
        </div>
        <div class="{{ $stat }}">
            <p class="text-[20px] leading-tight font-extrabold">{{ $counts['shop'] ?? 0 }}</p>
            <p class="text-[12px] text-[#5b6770]">barang dijual</p>
        </div>
        <div class="{{ $stat }}">
            <p class="text-[20px] leading-tight font-extrabold">{{ $counts['cod_done'] ?? 0 }}</p>
            <p class="text-[12px] text-[#5b6770]">COD selesai</p>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap justify-center gap-2.5">
        @if ($isOwner)
            <a href="{{ route('profile.edit') }}" class="inline-flex h-12 items-center justify-center rounded-full bg-[#e4eee9] px-6 text-[15px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Edit Profil</a>
            <a href="{{ route('products.create') }}" class="inline-flex h-12 items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-7 text-[15px] font-bold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">+ Jual Barang</a>
        @elsecan('startDirect', [App\Models\Conversation::class, $user])
            <form method="POST" action="{{ route('chat.direct.start', $user) }}">
                @csrf
                <button type="submit" class="inline-flex h-12 cursor-pointer items-center justify-center gap-2 rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-7 text-[15px] font-bold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                    </svg>
                    Chat Sekarang
                </button>
            </form>
        @elseif (auth()->guest())
            <a href="{{ route('login') }}" class="inline-flex h-12 items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-7 text-[15px] font-bold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">Login untuk chat</a>
        @endif
    </div>
</section>
