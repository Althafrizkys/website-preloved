<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-[20px] font-extrabold tracking-[-0.02em] text-[#00382a] sm:text-[22px]">Favorit</h2>
        <p class="mt-1 text-[13px] text-[#5b6770]">Barang yang kamu simpan dengan tombol hati. Hanya kamu yang bisa melihat daftar ini.</p>
    </div>
    <p class="text-[13px] text-[#5b6770]">{{ $items->total() }} barang</p>
</div>

@if ($items->isNotEmpty())
    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
        @foreach ($items as $product)
            <div class="relative">
                <x-product-card :product="$product" />
                @if ($product->status !== 'tersedia')
                    <span class="pointer-events-none absolute top-4 right-4 rounded-full bg-[#fdecec] px-2.5 py-1 text-[12px] font-bold text-[#9b3434]">Terjual</span>
                @endif
            </div>
        @endforeach
    </div>
    @if ($items->hasPages())
        <div class="mt-8">{{ $items->links() }}</div>
    @endif
@else
    <div class="rounded-[28px] border-2 border-dashed border-[#cfe0d7] bg-white px-5 py-12 text-center">
        <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada barang favorit</h3>
        <p class="mt-2 text-[14px] text-[#5b6770]">Tekan ikon hati di halaman barang untuk menyimpannya di sini.</p>
        <a href="{{ route('home') }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] px-6 text-[15px] font-bold text-white transition hover:brightness-110">Cari barang</a>
    </div>
@endif
