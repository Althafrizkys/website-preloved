<x-layouts.app
    :title="$user->name.' - Toko Seklov'"
    :description="'Toko ' . $user->name . ' di Seklov, marketplace preloved mahasiswa Karawang.'"
>
    <div class="mx-auto max-w-[1184px]">
        <nav class="mb-5 flex items-center gap-2 text-[13px] text-[#5b6770] sm:text-[14px]" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="font-medium text-[#00523f] hover:underline">Beranda</a>
            <span aria-hidden="true">›</span>
            <span class="font-semibold text-[#1f2933]">Toko {{ $user->name }}</span>
        </nav>

        <header class="rounded-[28px] border border-[#e1ece6] bg-white px-5 py-7 text-center sm:px-8">
            <h1 class="text-[26px] font-extrabold text-[#00382a] sm:text-[30px]">{{ $user->name }}</h1>
        </header>

        <section class="mt-6 sm:mt-8" aria-labelledby="store-products-title">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <h2 id="store-products-title" class="text-[20px] font-extrabold text-[#00382a] sm:text-[22px]">Barang dijual</h2>
                <p class="text-[13px] text-[#5b6770]">{{ $items->total() }} barang tersedia</p>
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
                    <h3 class="text-[18px] font-extrabold text-[#00382a]">Belum ada barang tersedia</h3>
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
