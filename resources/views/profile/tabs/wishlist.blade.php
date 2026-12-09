<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-[20px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[22px]">Permintaan Barang</h2>
        <p class="mt-1 text-[13px] text-[#5b6770]">{{ $isOwner ? 'Daftar barang yang sedang kamu cari' : 'Daftar barang yang sedang dicari oleh '.$user->name }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <p class="text-[13px] text-[#5b6770]">{{ $items->total() }} Barang Dicari</p>
        @if ($isOwner)
            <a href="{{ route('wishlist.create') }}" class="inline-flex h-11 items-center rounded-full bg-[#00523f] px-5 text-[14px] font-bold text-white transition hover:bg-[#006c52]">+ Tambah Wishlist</a>
        @endif
    </div>
</div>

@if ($items->isNotEmpty())
    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
        @foreach ($items as $wishlist)
            <x-wishlist-card :wishlist="$wishlist" :is-owner="$isOwner" />
        @endforeach
    </div>
    @if ($items->hasPages())
        <div class="mt-8">{{ $items->links() }}</div>
    @endif
@else
    <div class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-12 text-center">
        <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada permintaan barang</h3>
    </div>
@endif