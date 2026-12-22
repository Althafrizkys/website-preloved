<x-layouts.app title="Edit Produk">
    <nav class="mb-4 flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770]" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="font-semibold text-[#00523f] hover:underline">Beranda</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('products.show', $product) }}" class="font-semibold text-[#00523f] hover:underline">Produk Saya</a>
        <span aria-hidden="true">›</span>
        <span class="font-semibold text-[#1f2933]">Edit Produk</span>
    </nav>

    <div class="mb-5 sm:mb-6">
        <h1 class="text-[28px] leading-tight font-extrabold text-[#00382a] sm:text-[34px]">Edit produk</h1>
        <p class="mt-1.5 text-[15px] text-[#3f5249]">Perubahan baru tampil ke pembeli setelah kamu menyimpannya.</p>
    </div>

    @if (session('success'))
        <p role="status" class="mb-5 rounded-[18px] bg-[#dcefe6] px-4 py-3 text-[14px] font-medium text-[#00523f]">{{ session('success') }}</p>
    @endif
    @error('offered_price')
        <p role="alert" class="mb-5 rounded-[18px] bg-[#fdecec] px-4 py-3 text-[14px] font-medium text-[#9b3434]">{{ $message }}</p>
    @enderror

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:gap-7">
        <div class="flex flex-col gap-4 sm:gap-5">
            <section aria-labelledby="product-form-title">
                <h2 id="product-form-title" class="mb-3 text-[17px] font-extrabold text-[#1f2933]">Perbarui Detail Produk</h2>
                @include('products._form')
            </section>

            <section class="rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px] sm:p-6" aria-labelledby="manage-post-title">
                <h3 id="manage-post-title" class="text-[18px] font-extrabold text-[#00382a]">Kelola postingan</h3>
                <p class="mt-1 text-[13px] text-[#5b6770]">Tandai terjual bila barang sudah laku di luar Seklov, atau hapus postingan ini.</p>
                @if ($product->status === 'tersedia')
                    <x-boost-row :product="$product" class="mt-4" />
                @endif
                <div class="mt-4 flex flex-wrap gap-3">
                    @if ($product->status === 'tersedia')
                        <form method="POST" action="{{ route('products.status', $product) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="h-11 cursor-pointer rounded-full border-2 border-[#00523f] bg-white px-5 text-[14px] font-bold text-[#00523f] transition hover:bg-[#dcefe6]">Tandai terjual</button>
                        </form>
                    @else
                        <span class="inline-flex h-11 items-center rounded-full bg-[#dcefe6] px-5 text-[14px] font-bold text-[#00523f]">Barang sudah terjual</span>
                    @endif
                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus postingan barang ini? Tindakan ini tidak dapat dibatalkan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-11 cursor-pointer rounded-full border-2 border-[#e8c9c9] bg-white px-5 text-[14px] font-bold text-[#a12b2b] transition hover:bg-[#fdecec]">Hapus postingan</button>
                    </form>
                </div>
            </section>
        </div>

        @include('products._preview')
    </div>

    @include('negotiations._seller-conversations', [
        'product' => $product,
        'conversations' => $negotiationConversations,
    ])
</x-layouts.app>
