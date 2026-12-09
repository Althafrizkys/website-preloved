@props(['product', 'modal' => false])

@php
    $boost = $product->activeBoost;
    $cheapest = collect(config('seklov.boost.packages'))->min();
@endphp

{{-- Baris boost untuk pemilik barang (halaman produk & edit). --}}
<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-[20px] p-3 '.($boost ? 'bg-[#fff6dc]' : 'bg-[#f3f8f5]')]) }}>
    <span class="flex size-11 shrink-0 items-center justify-center rounded-full {{ $boost ? 'bg-[#f5c842] text-[#4a3500]' : 'bg-[#dcefe6] text-[#00523f]' }}" aria-hidden="true">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09Z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2Z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/></svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="text-[14px] font-extrabold text-[#1f2933]">{{ $boost ? 'Boost aktif' : 'Boost barang' }}</p>
        <p class="text-[12px] leading-snug text-[#5b6770]">
            @if ($boost)
                Tampil paling atas sampai {{ $boost->ends_at->locale('id')->translatedFormat('d M Y, H:i') }}
            @else
                Tampil paling atas di Beranda, mulai Rp{{ number_format($cheapest, 0, ',', '.') }}
            @endif
        </p>
    </div>
    @if ($modal)
        <button type="button" data-boost-open class="inline-flex h-10 shrink-0 cursor-pointer items-center rounded-full px-4 text-[13px] font-bold transition {{ $boost ? 'bg-white text-[#4a3500] shadow-[inset_0_0_0_1.5px_#e8cf7a] hover:bg-[#fffaf0]' : 'bg-[#00523f] text-white hover:bg-[#006c52]' }}">{{ $boost ? 'Perpanjang' : 'Boost' }}</button>
    @else
        <a href="{{ route('products.show', ['product' => $product, 'boost' => 'open']) }}" class="inline-flex h-10 shrink-0 cursor-pointer items-center rounded-full px-4 text-[13px] font-bold transition {{ $boost ? 'bg-white text-[#4a3500] shadow-[inset_0_0_0_1.5px_#e8cf7a] hover:bg-[#fffaf0]' : 'bg-[#00523f] text-white hover:bg-[#006c52]' }}">{{ $boost ? 'Perpanjang' : 'Boost' }}</a>
    @endif
</div>
