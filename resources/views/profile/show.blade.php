<x-layouts.app
    :title="$isOwner ? $user->name : $user->name.' - Toko Seklov'"
    :description="'Toko '.$user->name.' di Seklov, marketplace preloved mahasiswa Karawang.'"
>
    <nav class="mb-5 flex items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
        <span aria-hidden="true">›</span>
        <span class="font-semibold text-[#1f2933]">{{ $isOwner ? 'Profil Saya' : 'Profil Penjual' }}</span>
    </nav>

    @if (session('error'))
        <div role="alert" class="mb-4 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]">{{ session('error') }}</div>
    @endif
    @if (session('success'))
        <div role="status" class="mb-4 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]">{{ session('success') }}</div>
    @endif

    <x-profile-header :user="$user" :is-owner="$isOwner" :rating-avg="$ratingAvg" :rating-total="$counts['reviews']" :counts="$counts" />
    <x-profile-tabs :user="$user" :tab="$tab" :is-owner="$isOwner" :counts="$counts" />

    <section class="mx-auto mt-6 max-w-[1184px] sm:mt-8" data-swap-region="isi" data-swap-content>
        @include('profile.tabs.'.$tab)
    </section>
</x-layouts.app>