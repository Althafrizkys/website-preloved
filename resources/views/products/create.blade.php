@php($product = null)
<x-layouts.app title="Jual Barang">
    <nav class="mb-4 flex items-center gap-2 text-[13px] text-[#5b6770]" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="font-semibold text-[#00523f] hover:underline">Beranda</a>
        <span aria-hidden="true">›</span>
        <span class="font-semibold text-[#1f2933]">Jual Barang</span>
    </nav>

    <div class="mb-5 sm:mb-6">
        <h1 class="text-[28px] leading-tight font-extrabold text-[#00382a] sm:text-[34px]">Jual barang</h1>
        <p class="mt-1.5 text-[15px] text-[#3f5249]">Isi tiga langkah di bawah. Live Preview menunjukkan tampilan barangmu untuk pembeli.</p>
    </div>

    @if (session('success'))
        <p role="status" class="mb-5 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]">{{ session('success') }}</p>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:gap-7">
        <section aria-labelledby="product-form-title">
            <h2 id="product-form-title" class="mb-3 text-[17px] font-extrabold text-[#1f2933]">Tambahkan Detail Produk</h2>
            @include('products._form')
        </section>

        @include('products._preview')
    </div>
</x-layouts.app>
