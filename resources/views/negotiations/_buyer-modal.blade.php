@php
    $cover = $product->media->firstWhere('media_type', 'foto');
    $rupiah = fn ($value) => 'Rp'.number_format((float) $value, 0, ',', '.');
    $notice = 'mt-4 rounded-[18px] px-4 py-3 text-[14px] leading-snug font-medium';
@endphp

<div class="bg-white p-4 pb-5 sm:p-6">
    <div class="mx-auto mb-3 h-[5px] w-11 rounded-full bg-[#cfe0d7] sm:hidden" aria-hidden="true"></div>

    <header class="flex items-center justify-between gap-3">
        <h2 class="text-[19px] font-extrabold text-[#00382a] sm:text-[22px]">Nego Harga Produk</h2>
        <button type="button" data-nego-close aria-label="Tutup popup nego" class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] text-[#00523f] transition hover:bg-[#d6e6de]">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-linecap="round" stroke-width="2.5"/>
            </svg>
        </button>
    </header>

    <section class="mt-4 flex items-center gap-3.5 rounded-[20px] bg-[#f3f8f5] p-3">
        @if ($cover)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover->media_url) }}" alt="{{ $product->product_name }}" class="size-14 shrink-0 rounded-[14px] bg-[#dcefe6] object-cover sm:size-16">
        @else
            <div class="flex size-14 shrink-0 items-center justify-center rounded-[14px] bg-[#dcefe6] text-[#5b8f7a] sm:size-16" aria-hidden="true">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
            </div>
        @endif
        <div class="min-w-0">
            <p class="line-clamp-2 text-[15px] leading-snug font-extrabold text-[#1f2933]">{{ $product->product_name }}</p>
            <p class="mt-0.5 text-[13px] text-[#5b6770]">Harga Awal: <span class="font-bold text-[#00523f]">{{ $rupiah($product->price) }}</span></p>
        </div>
    </section>

    @if (session('success'))
        <p role="status" class="{{ $notice }} bg-[#dcefe6] text-[#00523f]">{{ session('success') }}</p>
    @endif

    @if ($agreedOffer)
        <div class="mt-4 rounded-[20px] bg-[#dcefe6] p-4">
            <p class="text-[14px] text-[#00382a]">Tawaran telah diterima. Harga yang disepakati: <strong class="text-[#00523f]">{{ $rupiah($agreedOffer->offered_price) }}</strong>.</p>
            <a href="{{ route('transactions.create', ['product' => $product, 'negotiation_id' => $agreedOffer->negotiation_id]) }}" class="mt-3 flex h-12 w-full items-center justify-center rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[15px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.25)] transition hover:brightness-110">
                Lanjut ke Pembayaran COD
            </a>
        </div>
    @elseif ($product->status !== 'tersedia')
        <p class="{{ $notice }} bg-[#e4eee9] text-[#3f5249]">Barang sudah terjual. Form tawaran tidak lagi tersedia.</p>
    @elseif ($negotiations->contains('status', 'menunggu'))
        <p class="{{ $notice }} bg-[#fff3d6] text-[#7a5600]">Tawaranmu sedang menunggu jawaban penjual. Kamu bisa mengirim tawaran baru setelah tawaran ini ditolak.</p>
    @elseif ($canOffer)
        <form method="POST" action="{{ route('negotiations.store', $product) }}" class="mt-5">
            @csrf
            <label for="offered_price" class="block text-[14px] font-bold text-[#1f2933]">Tawaranmu</label>
            <div class="mt-2 flex h-14 items-center gap-2 rounded-full border-2 bg-[#e4eee9] px-5 transition focus-within:bg-white {{ $errors->has('offered_price') ? 'border-[#dc2626]' : 'border-[#00523f]' }}">
                <span class="text-[15px] font-extrabold text-[#5b6770]">Rp</span>
                <input
                    id="offered_price"
                    name="offered_price"
                    type="number"
                    inputmode="numeric"
                    min="{{ $minimumOffer }}"
                    max="{{ (int) $product->price }}"
                    step="1"
                    value="{{ old('offered_price') }}"
                    data-offer-price
                    data-product-price="{{ (int) $product->price }}"
                    data-minimum-offer="{{ $minimumOffer }}"
                    required
                    placeholder="Contoh: 120000"
                    aria-describedby="offer-help"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[22px] font-extrabold text-[#1f2933] outline-none placeholder:text-[16px] placeholder:font-medium placeholder:text-[#8a979e] focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                    @error('offered_price') aria-invalid="true" @enderror
                >
            </div>
            @error('offered_price')
                <p class="mt-2 text-[13px] font-medium text-[#a12b2b]">{{ $message }}</p>
            @enderror

            <div class="mt-3 grid grid-cols-3 gap-2" role="group" aria-label="Potongan cepat">
                @foreach ([10, 15, 20] as $discount)
                    <button type="button" data-offer-discount="{{ $discount }}" aria-pressed="false" class="h-10 cursor-pointer rounded-full bg-white text-[14px] font-bold text-[#00523f] shadow-[inset_0_0_0_1.5px_#cfe0d7] transition hover:shadow-[inset_0_0_0_1.5px_#00523f] aria-pressed:bg-[#00523f] aria-pressed:text-white aria-pressed:shadow-none">−{{ $discount }}%</button>
                @endforeach
            </div>

            <p id="offer-help" class="mt-3 text-[13px] text-[#5b6770]">Minimal {{ $rupiah($minimumOffer) }} dan tidak lebih dari harga awal. Kamu dapat notifikasi saat penjual menjawab.</p>

            <button type="submit" class="mt-4 h-[52px] w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">Kirim Penawaran Nego</button>
        </form>
    @endif

    @include('negotiations._timeline', [
        'conversation' => $conversation,
        'negotiations' => $negotiations,
        'product' => $product,
        'canRespond' => false,
    ])
</div>
