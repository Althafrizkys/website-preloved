@php
    $packages = config('seklov.boost.packages');
    $boost = $product->activeBoost;
    $startsAt = $boost?->ends_at ?? now();
    $popularDays = 7;
    $selected = (int) old('days', $popularDays);
    $autoOpen = request()->query('boost') === 'open' || $errors->has('days');
@endphp

{{-- Modal boost (opsi B): dibuka dari baris "Boost barang" di halaman produk. --}}
<dialog
    data-boost-dialog
    data-auto-open="{{ $autoOpen ? 'true' : 'false' }}"
    aria-labelledby="boost-title"
    class="m-0 mt-auto max-h-[92vh] w-full max-w-none overflow-y-auto overscroll-contain rounded-t-[28px] border-0 bg-white p-0 text-[#1f2933] backdrop:bg-[#002f23]/45 sm:m-auto sm:w-[92vw] sm:max-w-[460px] sm:rounded-[30px] sm:shadow-[0_30px_70px_rgba(0,47,35,0.35)]"
>
    <form method="POST" action="{{ route('products.boost.store', $product) }}" class="p-5 sm:p-6">
        @csrf
        <div class="mx-auto mb-3 h-[5px] w-11 rounded-full bg-[#cfe0d7] sm:hidden" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3">
            <h2 id="boost-title" class="text-[20px] font-extrabold text-[#00382a]">Boost barang ini</h2>
            <button type="button" data-boost-close aria-label="Tutup" class="flex size-10 cursor-pointer items-center justify-center rounded-full bg-[#e4eee9] text-[#00523f] transition hover:bg-[#d6e6de]">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <p class="mt-1 text-[14px] text-[#5b6770]">Barangmu tampil paling atas di Beranda dengan bingkai dan label Boost.</p>

        @if ($boost)
            <p class="mt-3 rounded-[16px] bg-[#fff3d6] px-3.5 py-2.5 text-[13px] font-medium text-[#7a5600]">Boost aktif sampai <strong>{{ $boost->ends_at->locale('id')->translatedFormat('d M Y, H:i') }}</strong>. Paket baru menyambung setelahnya.</p>
        @endif

        <fieldset class="mt-5">
            <legend class="sr-only">Pilih durasi boost</legend>
            <div class="grid grid-cols-3 gap-2.5">
                @foreach ($packages as $days => $price)
                    <label class="relative block cursor-pointer">
                        <input type="radio" name="days" value="{{ $days }}" @checked($selected === $days)
                               data-boost-days="{{ $days }}"
                               data-boost-ends="{{ $startsAt->copy()->addDays($days)->locale('id')->translatedFormat('d M Y, H:i') }}"
                               class="peer sr-only">
                        @if ($days === $popularDays)
                            <span class="absolute -top-2.5 left-1/2 z-10 -translate-x-1/2 rounded-full bg-[#f5c842] px-2.5 py-0.5 text-[11px] font-extrabold whitespace-nowrap text-[#4a3500]">Paling laku</span>
                        @endif
                        <span class="flex flex-col items-center rounded-[20px] border-2 border-[#e1ece6] bg-white px-2 pt-4 pb-3.5 text-center transition peer-checked:border-[#00523f] peer-checked:bg-[#00523f] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[#00523f]/30 [&_[data-price]]:text-[#00523f] peer-checked:[&_[data-price]]:text-[#b7f0dc]">
                            <span class="text-[28px] leading-none font-extrabold">{{ $days }}</span>
                            <span class="mt-1 text-[12px] opacity-80">hari</span>
                            <span data-price class="mt-2.5 text-[15px] font-extrabold">Rp{{ number_format($price, 0, ',', '.') }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('days')
                <p class="mt-2 text-[13px] font-medium text-[#a12b2b]">{{ $message }}</p>
            @enderror
        </fieldset>

        <p class="mt-4 rounded-[16px] bg-[#f3f8f5] px-3.5 py-2.5 text-[13px] text-[#5b6770]">
            Aktif sampai <strong data-boost-ends-label class="text-[#1f2933]">{{ $startsAt->copy()->addDays($selected)->locale('id')->translatedFormat('d M Y, H:i') }}</strong>
        </p>
        <p class="mt-2 text-[12px] text-[#5b6770]"><strong class="text-[#1f2933]">Mode uji coba:</strong> pembayaran belum diaktifkan, boost langsung aktif tanpa biaya.</p>

        <button type="submit" class="mt-4 h-[52px] w-full cursor-pointer rounded-full bg-linear-to-r from-[#00523f] to-[#0b8f6c] text-[16px] font-extrabold text-white shadow-[0_8px_20px_rgba(0,82,63,0.28)] transition hover:brightness-110">
            Aktifkan boost <span data-boost-days-label>{{ $selected }}</span> hari
        </button>
    </form>
</dialog>
