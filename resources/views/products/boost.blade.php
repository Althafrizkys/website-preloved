@php
    $boost = $product->activeBoost;
    $selected = (int) old('days', array_key_last($packages));
    $cover = $product->media->first();
@endphp
<x-layouts.app title="Boost {{ $product->product_name }}">
    <nav class="mb-4 flex flex-wrap items-center gap-2 text-[13px] text-[#5b6770]" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="font-semibold text-[#00523f] hover:underline">Beranda</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('products.show', $product) }}" class="font-semibold text-[#00523f] hover:underline">{{ \Illuminate\Support\Str::limit($product->product_name, 40) }}</a>
        <span aria-hidden="true">›</span>
        <span class="font-semibold text-[#1f2933]">Boost</span>
    </nav>

    <div class="mx-auto max-w-[560px]">
        <h1 class="flex items-center gap-2 text-[28px] font-extrabold text-[#00382a] sm:text-[32px]">
            Boost
            <svg class="size-7 text-[#0b8f6c]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09Z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2Z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/></svg>
        </h1>

        <div class="mt-4 flex items-center gap-3 rounded-[20px] border border-[#e1ece6] bg-white p-3">
            <div class="size-14 shrink-0 overflow-hidden rounded-[14px] bg-[#dcefe6]">
                @if ($cover)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover->media_url) }}" alt="" class="size-full object-cover">
                @endif
            </div>
            <div class="min-w-0">
                <p class="truncate text-[15px] font-extrabold">{{ $product->product_name }}</p>
                <p class="text-[13px] font-bold text-[#00523f]">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>
            </div>
        </div>

        @if ($boost)
            <p role="status" class="mt-3 rounded-[18px] bg-[#fff3d6] px-4 py-3 text-[14px] font-medium text-[#7a5600]">
                Boost sedang aktif sampai <strong>{{ $boost->ends_at->locale('id')->translatedFormat('d M Y, H:i') }}</strong>. Paket baru akan menyambung setelahnya.
            </p>
        @endif

        <section class="mt-4 rounded-[24px] bg-[#dcefe6] p-5" aria-labelledby="boost-benefit-title">
            <h2 id="boost-benefit-title" class="text-[18px] font-extrabold text-[#00382a]">Bikin barangmu cepat laku</h2>
            <ul class="mt-3 space-y-2 text-[14px] text-[#1f2933]">
                @foreach (['Tampil paling atas di Beranda dan di "Lainnya di kategori ini"', 'Label Boost di kartu barang supaya lebih menonjol', 'Dilihat duluan oleh mahasiswa UNSIKA & UBP'] as $benefit)
                    <li class="flex gap-2.5">
                        <svg class="mt-0.5 size-[18px] shrink-0 text-[#00523f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        {{ $benefit }}
                    </li>
                @endforeach
            </ul>
        </section>

        <form method="POST" action="{{ route('products.boost.store', $product) }}" class="mt-5">
            @csrf
            <fieldset>
                <legend class="mb-3 text-[15px] font-extrabold text-[#1f2933]">Pilih durasi</legend>
                <div class="space-y-2.5">
                    @foreach ($packages as $days => $price)
                        <label class="block cursor-pointer">
                            <input type="radio" name="days" value="{{ $days }}" @checked($selected === $days) class="peer sr-only">
                            <span class="flex items-center justify-between gap-3 rounded-[20px] border-2 border-[#e1ece6] bg-white px-5 py-4 transition peer-checked:border-[#00523f] peer-checked:bg-[#f3f8f5] peer-focus-visible:ring-2 peer-focus-visible:ring-[#00523f]/30 [&_[data-check]]:opacity-0 peer-checked:[&_[data-check]]:opacity-100">
                                <span>
                                    <span class="block text-[16px] font-extrabold text-[#1f2933]">{{ $days }} hari</span>
                                    <span class="mt-0.5 block text-[20px] font-extrabold text-[#00523f]">Rp{{ number_format($price, 0, ',', '.') }}</span>
                                </span>
                                <span data-check class="flex size-9 items-center justify-center rounded-full bg-[#00523f] text-white transition" aria-hidden="true">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('days')
                    <p class="mt-2 text-[13px] font-medium text-[#a12b2b]">{{ $message }}</p>
                @enderror
            </fieldset>

            <p class="mt-4 rounded-[18px] bg-white px-4 py-3 text-[13px] text-[#5b6770] shadow-[inset_0_0_0_1px_#e1ece6]">
                <strong class="text-[#1f2933]">Mode uji coba:</strong> pembayaran belum diaktifkan, jadi boost langsung aktif tanpa dipotong biaya.
            </p>

            <div class="mt-5 flex gap-3">
                <a href="{{ route('products.show', $product) }}" class="inline-flex h-[52px] items-center justify-center rounded-full bg-[#e4eee9] px-6 text-[15px] font-bold text-[#00523f] transition hover:bg-[#d6e6de]">Batal</a>
                <button type="submit" class="h-[52px] flex-1 cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">Aktifkan boost</button>
            </div>
        </form>
    </div>
</x-layouts.app>
