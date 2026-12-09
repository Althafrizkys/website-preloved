@php
    $cover = $product?->media->firstWhere('media_type', 'foto');
    $previewVideo = $product?->media->firstWhere('media_type', 'video');
    $publicUrl = fn ($path) => \Illuminate\Support\Facades\Storage::disk('public')->url($path);
@endphp

<aside class="lg:sticky lg:top-6" aria-labelledby="live-preview-title">
    <div class="rounded-[24px] border border-[#e1ece6] bg-white p-5 sm:rounded-[28px] sm:p-6">
        <div class="flex items-center justify-between gap-3">
            <h2 id="live-preview-title" class="flex items-center gap-2 text-[16px] font-extrabold text-[#00382a]">
                <span class="size-2 rounded-full bg-[#0b8f6c]"></span> Live Preview
            </h2>
            <span class="text-[12px] text-[#5b6770]">Tampilan di beranda</span>
        </div>

        <div class="mx-auto mt-4 w-full max-w-[320px] rounded-[22px] bg-[#f3f8f5] p-2.5">
            <div class="relative overflow-hidden rounded-[16px] bg-[#e4eee9]">
                <img data-live-image @if ($cover) src="{{ $publicUrl($cover->media_url) }}" @endif alt="Pratinjau foto produk" class="{{ $cover ? '' : 'hidden' }} aspect-[4/3] w-full object-cover">
                <div data-live-placeholder class="{{ $cover ? 'hidden' : '' }} flex aspect-[4/3] items-center justify-center px-6 text-center text-[14px] font-medium text-[#5b6770]">Foto barang akan tampil di sini</div>
                <span data-live-condition data-empty-text="Kondisi barang" class="absolute top-2.5 left-2.5 rounded-full bg-white px-3 py-1 text-[12px] font-bold text-[#00523f] shadow-sm">{{ $product?->condition ?? 'Kondisi barang' }}</span>
            </div>
            <div data-live-photo-thumbnails role="group" aria-label="Pilih foto pratinjau" class="mt-2 hidden gap-2 overflow-x-auto py-1"></div>

            <div class="px-1.5 pt-3 pb-1.5">
                <p data-live-name data-empty-text="Nama barangmu" class="text-[17px] leading-snug font-bold text-[#1f2933]">{{ $product?->product_name ?? 'Nama barangmu' }}</p>
                <p data-live-category data-empty-text="Kategori" class="mt-1 text-[13px] text-[#5b6770]">{{ $product?->category?->category_name ?? 'Kategori' }}</p>
                <p data-live-price data-empty-text="Rp 0" class="mt-2 text-[22px] font-extrabold text-[#00523f]">{{ $product ? 'Rp '.number_format((float) $product->price, 0, ',', '.') : 'Rp 0' }}</p>
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    <span data-live-negotiable data-empty-text="Harga pas" class="rounded-full bg-[#dcefe6] px-3 py-1 text-[12px] font-bold text-[#00523f]">{{ $product ? ($product->is_negotiable ? 'Bisa nego' : 'Harga pas') : 'Harga pas' }}</span>
                    <span data-live-stock data-empty-text="Stok belum ditentukan" class="text-[12px] font-semibold text-[#3f5249]">{{ $product ? 'Stok tersedia: '.$product->stock.' unit' : 'Stok belum ditentukan' }}</span>
                </div>
            </div>
        </div>

        <video data-live-video @if ($previewVideo) src="{{ $publicUrl($previewVideo->media_url) }}" @endif controls preload="metadata" class="mx-auto mt-3 max-h-44 w-full max-w-[320px] rounded-[18px] bg-black {{ $previewVideo ? '' : 'hidden' }}"></video>

        <dl class="mt-5 grid gap-2 text-[13px]">
            <div class="flex justify-between gap-4 rounded-[14px] bg-[#f3f8f5] px-4 py-2.5">
                <dt class="text-[#5b6770]">Ukuran</dt>
                <dd data-live-size data-empty-text="Belum diisi" class="text-right font-semibold text-[#1f2933]">{{ $product?->size ?: 'Belum diisi' }}</dd>
            </div>
            <div class="flex justify-between gap-4 rounded-[14px] bg-[#f3f8f5] px-4 py-2.5">
                <dt class="text-[#5b6770]">Lama pemakaian</dt>
                <dd data-live-usage_period data-empty-text="Belum diisi" class="text-right font-semibold text-[#1f2933]">{{ $product?->usage_period ?: 'Belum diisi' }}</dd>
            </div>
            <div class="flex justify-between gap-4 rounded-[14px] bg-[#f3f8f5] px-4 py-2.5">
                <dt class="text-[#5b6770]">Kekurangan</dt>
                <dd data-live-defects data-empty-text="Tidak ada" class="text-right font-semibold text-[#1f2933]">{{ $product?->defects ?: 'Tidak ada' }}</dd>
            </div>
        </dl>

        <div class="mt-3 rounded-[18px] bg-[#f3f8f5] p-4">
            <p class="text-[13px] font-bold text-[#1f2933]">Deskripsi produk</p>
            <p data-live-description data-empty-text="Deskripsi barangmu akan muncul di sini agar calon pembeli mendapat informasi yang jelas." class="mt-1.5 text-[13px] leading-6 whitespace-pre-line text-[#3f5249]">{{ $product?->description ?: 'Deskripsi barangmu akan muncul di sini agar calon pembeli mendapat informasi yang jelas.' }}</p>
        </div>
        <p class="mt-4 text-center text-[12px] text-[#5b6770]">Pratinjau ikut berubah saat kamu mengisi form.</p>
    </div>
</aside>
