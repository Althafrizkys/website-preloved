<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-[20px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[22px]">{{ $isOwner ? 'Barang Saya' : 'Barang Dijual' }}</h2>
        <p class="mt-1 text-[13px] text-[#5b6770]">{{ $isOwner ? 'Daftar barang yang sedang kamu jual' : 'Daftar barang yang dijual oleh '.$user->name }}</p>
    </div>
    <p class="text-[13px] text-[#5b6770]">{{ $items->total() }} barang</p>
</div>

@if ($items->isNotEmpty())
    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
        @foreach ($items as $product)
            <x-product-card :product="$product" />
        @endforeach
    </div>
    @if ($items->hasPages())
        <div class="mt-8">{{ $items->links() }}</div>
    @endif
@else
    <div class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-12 text-center">
        <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada barang yang dijual</h3>
        @if ($isOwner)
            <a href="{{ route('products.create') }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-6 text-[15px] font-bold text-white transition hover:brightness-110">Mulai jual</a>
        @endif
    </div>
@endif